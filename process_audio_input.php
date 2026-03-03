<?php
// File: mod/salestrainer/classes/external/process_audio_input.php

namespace mod_salestrainer\external;

defined('MOODLE_INTERNAL') || die();

use external_api;
use external_function_parameters;
use external_value;
use external_single_structure;

/**
 * External function to process audio input: STT → LLM → (optional) TTS.
 *
 * @package    mod_salestrainer
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class process_audio_input extends external_api {

    /**
     * Parameter definitions.
     *
     * @return external_function_parameters
     */
    public static function mod_salestrainer_process_audio_input_parameters() {
        $contextstructure = new external_single_structure([
            'initial' => new external_value(
                PARAM_BOOL,
                'Flag to indicate initial AI response',
                VALUE_OPTIONAL,
                false
            ),
        ], 'Context for the simulation', VALUE_DEFAULT, []);

        return new external_function_parameters([
            'audiodata'    => new external_value(PARAM_RAW, 'Base64 audio', VALUE_DEFAULT, ''),
            'simulationid' => new external_value(PARAM_INT, 'Simulation ID'),
            'cmid'         => new external_value(PARAM_INT, 'Course module ID'),
            'attemptid'    => new external_value(PARAM_INT, 'Attempt ID', VALUE_DEFAULT, 0),
            'context'      => $contextstructure,
            'prompt'       => new external_value(PARAM_TEXT, 'Initial prompt', VALUE_DEFAULT, ''),
        ]);
    }
	public static function mod_salestrainer_process_audio_input($audiodata, $simulationid, $cmid, $attemptid, $context = [], $prompt = '') {
        global $CFG, $DB, $USER;

        // Validate inputs & context
        $params = compact('audiodata','simulationid','cmid','attemptid','context','prompt');
        self::validate_parameters(self::mod_salestrainer_process_audio_input_parameters(), $params);
        $modulecontext = \context_module::instance($cmid);
        self::validate_context($modulecontext);

        // Load simulation and persona
        $simulation = $DB->get_record('salestrainer_scenarios', ['id' => $simulationid]);
        if (!$simulation) {
            $simulation = self::get_fallback_simulation($simulationid);
        }
        $persona = null;
        $persona_sound = 'en-US-Chirp-HD-F';
        if (!empty($simulation->persona_id)) {
            $persona = $DB->get_record('salestrainer_personas', ['id' => $simulation->persona_id]);
			if(!empty($persona->avatar)){
				$avatar = array(
					'chase' => 'en-US-News-N',
					'olivia' => 'en-US-Chirp-HD-F', //en-US-Neural2-Joyce not exists
					'raj' => 'en-IN-Chirp3-HD-Charon',
					'maria' => 'en-US-Standard-G',
					'thomas' => 'en-US-Chirp3-HD-Puck',
					'aisha' => 'en-US-Chirp3-HD-Gacrux',
					'liam' => 'en-US-Chirp3-HD-Schedar',
					'sophie' => 'en-US-Chirp3-HD-Erinome',
					'carlos' => 'en-US-Chirp3-HD-Achird',
					'emily' => 'en-US-Chirp3-HD-Despina',
					'michael' => 'en-US-Studio-Q',
					'priya' => 'en-US-Chirp3-HD-Aoede',
					'jack' => 'en-US-Chirp3-HD-Umbriel',
					'isabella' => 'en-US-Chirp3-HD-Laomedeia',
					'ahmed' => 'en-US-Casual-K',
				);
				$persona_sound = $avatar[$persona->avatar];
			}
            if (!$persona) {
                $persona = self::get_fallback_persona($simulation->persona_id);
            }
        }

        $isInitial = !empty($context['initial']);

        // INITIAL TURN: send greeting + TTS
		if ($isInitial) {
			$aiText = trim($prompt) !== '' ? $prompt : 'Hello, how can I assist you today?';
			$audioBase64 = '';
			$ttsApiKey = get_config('mod_salestrainer','google_cloud_api_key');
			if ($ttsApiKey) {
				$langcode = 'en-US';
				if(!empty($persona->avatar)){
					if($persona->avatar == 'raj'){
						$langcode = 'en-IN';
					}
				}
				$payload = [
					'input' => ['text' => $aiText],
					'voice' => [
						'languageCode' => $langcode,
						'name' => $persona_sound // Updated voice name
					],
					'audioConfig' => ['audioEncoding' => 'MP3'],
				];
				$ch = curl_init("https://texttospeech.googleapis.com/v1/text:synthesize?key={$ttsApiKey}");
				curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
				curl_setopt($ch, CURLOPT_POST, true);
				curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
				curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
				$resp = curl_exec($ch); curl_close($ch);
				$json = json_decode($resp, true);
				$audioBase64 = $json['audioContent'] ?? '';
			}
			return ['message' => $aiText, 'audio_data' => $audioBase64, 'action' => 'start_recording'];
		}


        // SUBSEQUENT TURNS: require audio
        if (empty($audiodata)) {
            throw new \moodle_exception('invalidaudiodata','salestrainer');
        }
        $binary = base64_decode($audiodata);
        if ($binary === false) {
            throw new \moodle_exception('invalidaudiodata','salestrainer');
        }

        // STT: WebM/Opus
        $speechKey = get_config('mod_salestrainer','google_cloud_api_key');
		if (empty($speechKey)) {
			throw new \moodle_exception('missinggoogleapikey','salestrainer');
		}

		// Step 1: Upload to GCS
		$filename = 'audio_' . time() . '_' . $USER->id . '.webm';
		$gcsUri = self::upload_to_gcs($binary, $filename);

		// Step 2: Trigger LongRunningRecognize
		$operation = self::call_longrunningrecognize($gcsUri, $speechKey);

		// Step 3: Poll for transcript
		$transcribed = self::poll_transcription_result($operation, $speechKey);

        if (trim($transcribed) === '') {
            throw new \moodle_exception('stttranscriptionempty','salestrainer');
        }

        // Log user message
        $DB->insert_record('salestrainer_messages', (object)[
			'userid' => $USER->id,
            'simulationid' => $simulationid,
            'attemptid'    => $attemptid,
            'role'         => 'user',
            'message'      => $transcribed,
            'timecreated'  => time(),
        ]);

        // Build history
        $msgs = $DB->get_records('salestrainer_messages', ['userid' => $USER->id, 'attemptid' => $attemptid], 'timecreated ASC');
        $history = array_map(fn($m) => ['role' => $m->role, 'content' => $m->message], $msgs);

        // LLM invocation with retries
        require_once($CFG->dirroot . '/mod/salestrainer/classes/local/llm_client.php');
        $provider = $simulation->llmprovider ?: get_config('mod_salestrainer','llmprovider');
        $responseData = false;
        $maxRetries = 2;
        $attempt = 0;
		// we are using maxtries because if llmapi fail due to network error or other reason then retry for second time
        while ($responseData === false && $attempt < $maxRetries) {
            try {
                switch ($provider) {
                    case 'openai':
                        $responseData = \mod_salestrainer\local\llm_client::call_openai_message(
                            $transcribed, $simulation, $persona, $history, false
                        );
                        break;
                    case 'claude':
                        $responseData = \mod_salestrainer\local\llm_client::call_claude_message(
                            $transcribed, $simulation, $persona, $history, false
                        );
                        break;
                    default:
                        throw new \moodle_exception('unknownllmprovider','salestrainer');
                }
            } catch (\Exception $e) {
                \mod_salestrainer\local\llm_client::log_error(
                    "LLM call failed [{$provider}] attempt #" . ($attempt + 1) . ": " . $e->getMessage()
                );
                sleep(1);
            }
            $attempt++;
        }

        if (empty($responseData['message'])) {
            throw new \moodle_exception('llmreturnedempty','salestrainer');
        }
        $aiText = $responseData['message'];
		// var_dump($aiText);die('enter');
        // Log assistant message
        $DB->insert_record('salestrainer_messages', (object)[
			'userid' => $USER->id,
            'simulationid' => $simulationid,
            'attemptid'    => $attemptid,
            'role'         => 'assistant',
            'message'      => $aiText,
            'metadata'     => json_encode($responseData['metadata'] ?? []),
            'timecreated'  => time(),
        ]);

        // TTS
        $audioBase64 = '';
        $ttsKey = get_config('mod_salestrainer','google_cloud_api_key');
        if ($ttsKey) {
            $payload = [
                'input'       => ['text' => $aiText],
				'voice' => [
					'languageCode' => 'en-US',
					'name' => $persona_sound // Updated voice name
				],
                'audioConfig' => ['audioEncoding' => 'MP3'],
            ];
            $ch2 = curl_init("https://texttospeech.googleapis.com/v1/text:synthesize?key={$ttsKey}");
            curl_setopt($ch2, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch2, CURLOPT_POST, true);
            curl_setopt($ch2, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
            curl_setopt($ch2, CURLOPT_POSTFIELDS, json_encode($payload));
            $ttsResp = curl_exec($ch2);
            curl_close($ch2);
            $ttsJson = json_decode($ttsResp, true);
            $audioBase64 = $ttsJson['audioContent'] ?? '';
        }

        return ['message' => $aiText, 'audio_data' => $audioBase64, 'action' => 'start_recording'];
    }
    /**
     * Core processing: decode, STT, LLM conversation, TTS.
     *
     * @param string $audiodata
     * @param int    $simulationid
     * @param int    $cmid
     * @param int    $attemptid
     * @param array  $context
     * @param string $prompt
     * @return array
     * @throws \moodle_exception
     */
/* 	public static function mod_salestrainer_process_audio_input($audiodata, $simulationid, $cmid, $attemptid, $context = [], $prompt = '') {
		global $CFG, $DB, $USER;

		$params = compact('audiodata', 'simulationid', 'cmid', 'attemptid', 'context', 'prompt');
		self::validate_parameters(self::mod_salestrainer_process_audio_input_parameters(), $params);
		$modulecontext = \context_module::instance($cmid);
		self::validate_context($modulecontext);

		$simulation = $DB->get_record('salestrainer_scenarios', ['id' => $simulationid]);
		if (!$simulation) {
			$simulation = self::get_fallback_simulation($simulationid);
		}

		$persona_sound = 'nova'; // OpenAI voice
		$persona = null;
		if (!empty($simulation->persona_id)) {
			$persona = $DB->get_record('salestrainer_personas', ['id' => $simulation->persona_id]);
			if (!$persona) {
				$persona = self::get_fallback_persona($simulation->persona_id);
			}
		}

		$isInitial = !empty($context['initial']);

		// INITIAL GREETING + TTS
		if ($isInitial) {
			$aiText = trim($prompt) !== '' ? $prompt : 'Hello, how can I assist you today?';
			$audioBase64 = '';
			$openaiKey = get_config('mod_salestrainer', 'openai_api_key');

			if ($openaiKey) {
				$payload = [
					'model' => 'tts-1',
					'input' => $aiText,
					'voice' => $persona_sound,
					'response_format' => 'mp3'  // ✅ Use valid audio format
				];
				$ch = curl_init("https://api.openai.com/v1/audio/speech");
				curl_setopt_array($ch, [
					CURLOPT_RETURNTRANSFER => true,
					CURLOPT_POST => true,
					CURLOPT_HTTPHEADER => [
						'Content-Type: application/json',
						'Authorization: Bearer ' . $openaiKey,
					],
					CURLOPT_POSTFIELDS => json_encode($payload),
				]);
				$resp = curl_exec($ch);
				curl_close($ch);
				
				// ✅ Encode binary audio response as base64
				$audioBase64 = base64_encode($resp);
			}

			return ['message' => $aiText, 'audio_data' => $audioBase64, 'action' => 'start_recording'];
		}

		// STT: Transcribe user input
		if (empty($audiodata)) {
			throw new \moodle_exception('invalidaudiodata', 'salestrainer');
		}

		$binary = base64_decode($audiodata);
		if ($binary === false) {
			throw new \moodle_exception('invalidaudiodata', 'salestrainer');
		}

		$openaiKey = get_config('mod_salestrainer', 'openai_api_key');
		if (empty($openaiKey)) {
			throw new \moodle_exception('missingopenaiapikey', 'salestrainer');
		}

		// Save audio to temp file for Whisper
		$tempFile = tempnam(sys_get_temp_dir(), 'audio_') . '.webm';
		file_put_contents($tempFile, $binary);

		$ch = curl_init('https://api.openai.com/v1/audio/transcriptions');
		curl_setopt_array($ch, [
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_POST => true,
			CURLOPT_HTTPHEADER => [
				'Authorization: Bearer ' . $openaiKey,
			],
			CURLOPT_POSTFIELDS => [
				'file' => new \CURLFile($tempFile, 'audio/webm', 'audio.webm'),
				'model' => 'whisper-1',
			],
		]);
		$response = curl_exec($ch);
		curl_close($ch);
		unlink($tempFile);

		$data = json_decode($response, true);
		$transcribed = $data['text'] ?? '';

		if (trim($transcribed) === '') {
			throw new \moodle_exception('stttranscriptionempty', 'salestrainer');
		}

		// Log user message
		$DB->insert_record('salestrainer_messages', (object)[
			'userid' => $USER->id,
			'simulationid' => $simulationid,
			'attemptid' => $attemptid,
			'role' => 'user',
			'message' => $transcribed,
			'timecreated' => time(),
		]);

		// Build message history
		$msgs = $DB->get_records('salestrainer_messages', ['userid' => $USER->id, 'attemptid' => $attemptid], 'timecreated ASC');
		$history = array_map(fn($m) => ['role' => $m->role, 'content' => $m->message], $msgs);

		// LLM call
		require_once($CFG->dirroot . '/mod/salestrainer/classes/local/llm_client.php');
		$provider = $simulation->llmprovider ?: get_config('mod_salestrainer', 'llmprovider');
		$responseData = false;
		$maxRetries = 2;
		$attempt = 0;

		while ($responseData === false && $attempt < $maxRetries) {
			try {
				switch ($provider) {
					case 'openai':
						$responseData = \mod_salestrainer\local\llm_client::call_openai_message(
							$transcribed, $simulation, $persona, $history, false
						);
						break;
					case 'claude':
						$responseData = \mod_salestrainer\local\llm_client::call_claude_message(
							$transcribed, $simulation, $persona, $history, false
						);
						break;
					default:
						throw new \moodle_exception('unknownllmprovider', 'salestrainer');
				}
			} catch (\Exception $e) {
				\mod_salestrainer\local\llm_client::log_error(
					"LLM call failed [{$provider}] attempt #" . ($attempt + 1) . ": " . $e->getMessage()
				);
				sleep(1);
			}
			$attempt++;
		}

		if (empty($responseData['message'])) {
			throw new \moodle_exception('llmreturnedempty', 'salestrainer');
		}

		$aiText = $responseData['message'];

		// Log assistant message
		$DB->insert_record('salestrainer_messages', (object)[
			'userid' => $USER->id,
			'simulationid' => $simulationid,
			'attemptid' => $attemptid,
			'role' => 'assistant',
			'message' => $aiText,
			'metadata' => json_encode($responseData['metadata'] ?? []),
			'timecreated' => time(),
		]);

		// TTS using OpenAI
		$audioBase64 = '';
		if ($openaiKey) {
			$payload = [
				'model' => 'tts-1',
				'input' => $aiText,
				'voice' => $persona_sound,
				'response_format' => 'mp3'  // ✅ Use valid audio format
			];
			$ch2 = curl_init("https://api.openai.com/v1/audio/speech");
			curl_setopt_array($ch2, [
				CURLOPT_RETURNTRANSFER => true,
				CURLOPT_POST => true,
				CURLOPT_HTTPHEADER => [
					'Content-Type: application/json',
					'Authorization: Bearer ' . $openaiKey,
				],
				CURLOPT_POSTFIELDS => json_encode($payload),
			]);
			$ttsResp = curl_exec($ch2);
			curl_close($ch2);

			// ✅ Encode binary audio as base64 so JS can play it
			$audioBase64 = base64_encode($ttsResp);
		}

		return ['message' => $aiText, 'audio_data' => $audioBase64, 'action' => 'start_recording'];
	}
 */
	private static function get_google_access_token() {
		global $CFG;
		$serviceAccountPath = $CFG->dirroot.'/mod/salestrainer/gcs_service_account.json';

		// Step 1: Load and validate JSON credentials
		if (!file_exists($serviceAccountPath)) {
			throw new \moodle_exception('gcs_auth_failed', 'salestrainer', '', null, 'Service account JSON file not found.');
		}

		$json = json_decode(file_get_contents($serviceAccountPath), true);
		if (!$json || empty($json['client_email']) || empty($json['private_key'])) {
			throw new \moodle_exception('gcs_auth_failed', 'salestrainer', '', null, 'Invalid or incomplete JSON credentials.');
		}

		// Step 2: Build JWT header and claims
		$header = ['alg' => 'RS256', 'typ' => 'JWT'];
		$now = time();
		$claims = [
			'iss' => $json['client_email'],
			'scope' => 'https://www.googleapis.com/auth/cloud-platform',
			'aud' => 'https://oauth2.googleapis.com/token',
			'exp' => $now + 3600,
			'iat' => $now
		];

		// Step 3: Encode parts
		$encodedHeader = self::base64url_encode(json_encode($header));
		$encodedClaims = self::base64url_encode(json_encode($claims));
		$signatureInput = $encodedHeader . '.' . $encodedClaims;

		// Step 4: Sign the JWT
		$privateKey = openssl_pkey_get_private($json['private_key']);
		if (!$privateKey) {
			throw new \moodle_exception('gcs_auth_failed', 'salestrainer', '', null, 'Failed to load private key.');
		}
		
		if (!openssl_sign($signatureInput, $signature, $privateKey, OPENSSL_ALGO_SHA256)) {
			throw new \moodle_exception('gcs_auth_failed', 'salestrainer', '', null, 'Failed to sign JWT.');
		}
		
		openssl_free_key($privateKey); // Clean up the key resource

		// Step 5: Assemble final JWT
		$encodedSignature = self::base64url_encode($signature);
		$jwt = $signatureInput . '.' . $encodedSignature;

		// Step 6: Request access token with proper error handling
		// Build the POST body manually to ensure proper encoding
		$postBody = 'grant_type=' . urlencode('urn:ietf:params:oauth:grant-type:jwt-bearer') . 
					'&assertion=' . urlencode($jwt);

		$ch = curl_init('https://oauth2.googleapis.com/token');
		curl_setopt_array($ch, [
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_POST => true,
			CURLOPT_POSTFIELDS => $postBody, // Use manually built string instead of array
			CURLOPT_HTTPHEADER => [
				'Content-Type: application/x-www-form-urlencoded',
				'Accept: application/json'
			],
			CURLOPT_TIMEOUT => 30,
			CURLOPT_CONNECTTIMEOUT => 10,
			CURLOPT_SSL_VERIFYPEER => true,
			CURLOPT_SSL_VERIFYHOST => 2,
			CURLOPT_VERBOSE => false // Set to true for debugging if needed
		]);

		$response = curl_exec($ch);
		$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
		$curlError = curl_error($ch);
		curl_close($ch);

		// Handle cURL errors
		if ($response === false || !empty($curlError)) {
			throw new \moodle_exception('gcs_auth_failed', 'salestrainer', '', null, 
				"cURL error: $curlError");
		}

		$data = json_decode($response, true);

		// Enhanced error handling
		if ($httpCode !== 200) {
			$errorMsg = "HTTP $httpCode";
			if (isset($data['error'])) {
				$errorMsg .= " - " . $data['error'];
				if (isset($data['error_description'])) {
					$errorMsg .= ": " . $data['error_description'];
				}
			}
			throw new \moodle_exception('gcs_auth_failed', 'salestrainer', '', null, $errorMsg);
		}

		if (empty($data['access_token'])) {
			throw new \moodle_exception('gcs_auth_failed', 'salestrainer', '', null, 
				'No access token in response: ' . $response);
		}

		return $data['access_token'];
	}

	/**
	 * Enhanced base64url_encode method with validation
	 */
	private static function base64url_encode($data) {
		if (empty($data)) {
			throw new \moodle_exception('gcs_auth_failed', 'salestrainer', '', null, 
				'Cannot encode empty data');
		}
		return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
	}

	private static function upload_to_gcs($binary, $filename) {
		$accessToken = self::get_google_access_token();
		// $bucket = 'salestrainer-multidev-audio';//get_config('mod_salestrainer', 'gcs_bucket'); // Must be set in admin config
		$bucket = get_config('mod_salestrainer', 'google_cloud_bucket');

		if (empty($bucket)) {
			throw new \moodle_exception('missinggcsbucket', 'salestrainer');
		}

		$url = "https://storage.googleapis.com/upload/storage/v1/b/{$bucket}/o?uploadType=media&name=" . urlencode($filename);

		$ch = curl_init($url);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_POST, true);
		curl_setopt($ch, CURLOPT_HTTPHEADER, [
			"Authorization: Bearer {$accessToken}",
			"Content-Type: audio/webm"
		]);
		curl_setopt($ch, CURLOPT_POSTFIELDS, $binary);
		$response = curl_exec($ch);
		$status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
		curl_close($ch);

		if ($status !== 200) {
			throw new \moodle_exception('gcso_upload_failed', 'salestrainer', '', null, $response);
		}

		return "gs://{$bucket}/{$filename}";
	}

	/**
	 * Calls Google's longrunningrecognize API with a GCS URI.
	 */
	private static function call_longrunningrecognize($gcsUri) {
		$accessToken = self::get_google_access_token(); // Use service account token

		$payload = [
			'config' => [
				'encoding' => 'WEBM_OPUS',
				'languageCode' => 'en-US',
				'enableAutomaticPunctuation' => true,
				'enableWordTimeOffsets' => false,
				'speechContexts' => [
					['phrases' => ['simulation', 'product name', 'objection', 'training module', 'customer service']]
				]
			],
			'audio' => [
				'uri' => $gcsUri
			]
		];

		$ch = curl_init("https://speech.googleapis.com/v1/speech:longrunningrecognize");
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_POST, true);
		curl_setopt($ch, CURLOPT_HTTPHEADER, [
			'Content-Type: application/json',
			"Authorization: Bearer {$accessToken}"
		]);
		curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
		$resp = curl_exec($ch);
		curl_close($ch);

		$json = json_decode($resp, true);
		if (!isset($json['name'])) {
			throw new \moodle_exception('sttapi_long_error', 'salestrainer', '', null, $resp);
		}

		return $json['name']; // Operation name
	}

	/**
	 * Polls the longrunningrecognize operation until transcription is available.
	 */
	private static function poll_transcription_result($operationName) {
		$accessToken = self::get_google_access_token();
		$url = "https://speech.googleapis.com/v1/operations/{$operationName}";

		$waitTimes = [3, 5, 7, 10, 10, 15, 15, 20]; // ~85s max
		foreach ($waitTimes as $wait) {
			sleep($wait);
			$ch = curl_init($url);
			curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
			curl_setopt($ch, CURLOPT_HTTPHEADER, [
				"Authorization: Bearer {$accessToken}"
			]);
			$resp = curl_exec($ch);
			curl_close($ch);

			$json = json_decode($resp, true);
			if (!empty($json['done'])) {
				return $json['response']['results'][0]['alternatives'][0]['transcript'] ?? '';
			}
		}

		throw new \moodle_exception('stt_timeout', 'salestrainer');
	}


    /**
     * Return structure.
     *
     * @return external_single_structure
     */
    public static function mod_salestrainer_process_audio_input_returns() {
        return new external_single_structure([
            'message'    => new external_value(PARAM_TEXT, 'AI text'),
            'audio_data' => new external_value(PARAM_RAW, 'Base64 MP3', VALUE_DEFAULT, ''),
            'action'     => new external_value(PARAM_TEXT, 'Next action', VALUE_DEFAULT, ''),
        ]);
    }

    /**
     * Create a fallback simulation object if not found.
     */
    private static function get_fallback_simulation($id) {
        $sim = new \stdClass();
        $sim->id = $id;
        $sim->persona_id = 0;
        return $sim;
    }

    /**
     * Create a fallback persona object if not found.
     */
    private static function get_fallback_persona($id) {
        $p = new \stdClass();
        $p->id = $id;
        return $p;
    }
}
