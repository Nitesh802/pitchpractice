define(['jquery', 'core/str', 'core/form-autocomplete', 'local_custompages/jquery-confirm', 'core/notification', 'core/ajax'], function($, str, autocomplete, confirm, notification, Ajax) {
    return {
        init: function(userdata) {
            /**** Toggle Content ****/
			$('.email-section-header, .email-section-header-after').on('click', function () {
				const header = $(this);
				const targetSelector = header.data('target');
				const content = header.next(targetSelector);
				const icon = header.find('.toggle-icon');

				content.stop(true, true).slideToggle('slow', function () {
					if (content.is(':visible')) {
						icon.removeClass('fa-chevron-right').addClass('fa-chevron-down');
					} else {
						icon.removeClass('fa-chevron-down').addClass('fa-chevron-right');
					}
				});
			});

			$(document).on("click", ".scenario-section .seereasoning", function(e) {
				$('.scenario-section .reasoningcontainer').slideDown();
				$('.scenario-section .seereasoning').hide();
				$('.scenario-section .hidereasoning').show();
			});

			$(document).on("click", ".scenario-section .hidereasoning", function(e) {
				$('.scenario-section .reasoningcontainer').slideUp();
				$('.scenario-section .seereasoning').show();
				$('.scenario-section .hidereasoning').hide();
			});
	
            /**** Set Textarea Height ****/
            const textarea = document.querySelector('.email-section #message');
            if (textarea) { // Ensure the textarea exists
                function adjustHeight(element) {
                    element.style.height = 'auto'; // Reset height
                    element.style.height = element.scrollHeight + 'px'; // Set height to scrollHeight
                }

                // Adjust height on input
                textarea.addEventListener('input', function () {
                    adjustHeight(this);
                });

                // Initial adjustment
                adjustHeight(textarea);
            } else {
                console.warn('Textarea with selector .email-section #message not found.');
            }
			
			/*************************************************************All submissions page js*******************************************************/
			function update_user_filter(){
				var stringkeys = [{
					key: 'changeuser',
					component: 'mod_assign'
				}];

				M.util.js_pending('participant_selector');
				str.get_strings(stringkeys).done(function(langstrings) {
					var placeholder = langstrings[0];
					var noSelectionString = langstrings[1];
					autocomplete.enhance('#change-user-select', true, 'mod_pitchperfect/participant_selector', placeholder,
						false, true, noSelectionString, true)
						.then(function() {
							M.util.js_complete('participant_selector');
							return;
						})
						.fail(Notification.exception);
				}).fail(Notification.exception);
			}
			
			update_user_filter(); //update user filter
			
            const toggleLink = $('#toggle-filters');
            const filterConfiguration = $('#filter-configuration');

            // Toggle filter configuration visibility on link click
            toggleLink.on('click', function(event) {
                event.preventDefault(); // Prevent default anchor behavior
                filterConfiguration.toggle(); // Toggle the visibility
            });

            // Close filter configuration when clicking outside
            $(document).on('click', function(event) {
                if (!$(event.target).closest('#toggle-filters, #filter-configuration').length) {
                    filterConfiguration.hide(); // Hide the filter configuration
                }
            });
			
			
			//click on user
            const region = $('.allsubmissionsheader');
            region.find('[data-action="change-user"]').on('change', function() {
                const select = region.find('[data-action="change-user"]');
                const userid = parseInt(select.val(), 10);
                if (!isNaN(userid) && userid > 0) {
                    $('#change-user-select').attr('data-selected', userid);
                    $(document).trigger('user-changed', userid);
                }
            });
			$(document).on('user-changed', function(event, userid) {
				updateUserDetails(userid);
				updateSubmissionDetails(userid);
				updateURL(userid);
			});

            var filteredUsers = [];

            // Load the user list dynamically
            loadUsers().then(function(users) {
				filteredUsers = users;
                if (!filteredUsers.length) {
                    console.warn('No users found.');
                }
            }).catch(function(error) {
                console.error('Error fetching user list:', error);
            });

            // Handle Next User
            region.find('[data-action="next-user"]').on('click', function(e) {
                e.preventDefault();
                navigateToUser('next');
            });

            // Handle Previous User
            region.find('[data-action="previous-user"]').on('click', function(e) {
                e.preventDefault();
                navigateToUser('previous');
            });
			
			/////submission filter change
			$('#filter-configuration .custom-select').on('change', function() {
				var selectedStatus = $('#filter-configuration .custom-select').val();
				var userIdToCheck = parseInt($('#change-user-select').attr('data-selected'), 10);
				var currentuser = parseInt($('#change-user-select').attr('data-currentuserid'), 10);
/* 				var preferences = [{
					'name': 'pitchperfect_statusfilter',
					'value': selectedStatus,
					'userid': currentuser
				}];

				var request = {
					methodname: 'core_user_set_user_preferences',
					args: {
						preferences: preferences
					}
				};
				Ajax.call([request])[0]
					.then(function(data) {
						console.log('Preferences updated:', data);
						if (data.saved) {
							console.log('Preference saved successfully.');
						} else if (data.warnings && data.warnings.length) {
							console.warn('Warnings:', data.warnings);
						}
					})
					.catch(Notification.exception); */
				
				loadUsers().then(function(users) {
					if(selectedStatus == 0){
						filteredUsers = users;
					}else{
						filteredUsers = users.filter(function(user) {
							return user.submissionstatus === selectedStatus;
						});
					}
					if (!filteredUsers.length) {
						console.warn('No users found.');
					}else{
						var userExists = filteredUsers.some(user => user.id === userIdToCheck);
						if (!userExists) {
							$('#page-mod-pitchperfect-allsubmissions .studentsubmissionafter').html('<div class="container"><h3 class="nouserincontainer">No user selected</h3></div>');
							$('.allsubmissionsheader .userdetails').html('<h3 class="nouser">No user selected</h3>');
						}else{
							updateUserDetails(userIdToCheck);
							updateSubmissionDetails(userIdToCheck);
						}
					}
				}).catch(function(error) {
					console.error('Error fetching user list:', error);
				});
			});
			function loadUsers() {
                const select = region.find('[data-action="change-user"]');
                const assignmentId = select.data('assignmentid');

                return Ajax.call([{
                    methodname: 'mod_pitchperfect_list_participants',
                    args: {
                        pitchperfectid: assignmentId,
                        filter: '',
                        onlyids: true,
                        tablesort: true
                    }
                }])[0].then(function(response) {
                    return response; // Return the list of users
                });
            }

            /**
             * Navigate to the next or previous user
             * @param {String} direction - "next" or "previous"
             */
            function navigateToUser(direction) {
                if (!filteredUsers.length) {
                    console.warn('No users to navigate.');
                    return;
                }
				var currentUserId = $('#change-user-select').attr('data-selected');
                const select = region.find('[data-action="change-user"]');
                const currentIndex = filteredUsers.findIndex(user => user.id == currentUserId);
                const count = filteredUsers.length;

                let newIndex;
                if (direction === 'next') {
                    newIndex = (currentIndex + 1) % count; // Loop to the start if at the end
                } else if (direction === 'previous') {
                    newIndex = (currentIndex - 1 + count) % count; // Loop to the end if at the start
                }

                const newUserId = filteredUsers[newIndex].id;
                currentUserId = newUserId; // Update the current user ID
                select.attr('data-selected', newUserId);
                $(document).trigger('user-changed', newUserId);
            }

			/**
			 * Update user details section with a spinner and fetch updated content.
			 * @param {int} userid - The ID of the user whose details are being fetched.
			 */
			function updateUserDetails(userid) {
				$('.allsubmissionsheader .userdetails').html('<i class="fa-solid fa-spinner fa-spin"></i>');
				$.ajax({
					url: 'get_participant.php',
					data: {
						id: userid,
						'sesskey': M.cfg.sesskey
					},
					dataType: 'json',
					success: function(data) {
						$('.allsubmissionsheader .userdetails').html(data.html);
					},
					error: function(xhr, status, error) {
						console.error('Error fetching user details:', xhr, error, status);
					}
				});
			}

			/**
			 * Update submission details section with a spinner and fetch updated content.
			 * @param {int} userid - The ID of the user whose submission details are being fetched.
			 */
			function updateSubmissionDetails(userid) {
				var cmid = $('.allsubmissionsheader #change-user-select').attr('data-cmid');
				$('#page-mod-pitchperfect-allsubmissions .studentsubmissionafter .container').html('<i class="fa-solid fa-spinner fa-spin"></i>');
				$.ajax({
					url: 'get_submission.php',
					data: {
						userid: userid,
						cmid: cmid,
						'sesskey': M.cfg.sesskey
					},
					dataType: 'json',
					success: function(data) {
						$('#page-mod-pitchperfect-allsubmissions .studentsubmissionafter').html(data.html);
					},
					error: function(xhr, status, error) {
						console.error('Error fetching submission details:', xhr, error, status);
					}
				});
			}

			/**
			 * Update the browser URL with the new user ID without reloading the page.
			 * @param {int} userid - The ID of the user to set in the URL.
			 */
			function updateURL(userid) {
				var url = new URL(window.location);
				url.searchParams.set('userid', userid);
				window.history.replaceState({}, "", url);
			}
			///////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
        }
    };
});
