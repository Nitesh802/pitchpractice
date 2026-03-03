define([
    'jquery', 
    'core/str', 
    'core/form-autocomplete', 
    'local_custompages/jquery-confirm', 
    'core/notification', 
    'core/ajax'
], function($, str, autocomplete, confirm, notification, Ajax) {
    return {
        init: function(userdata) {
            $('.deletesub').on('click', function(){
				var user = $(this).attr('data-user');
				var cmid = $(this).attr('data-cm');
				var cid = $(this).attr('data-course');
                var msg = '<p>Are you sure you want to delete this user’s submission? This cannot be undone.</p>';
                $.confirm({
                    title: '<i class="fa-light fa-exclamation-circle"></i> Delete Submission',
                    boxWidth: '577px',
                    useBootstrap: false,
                    containerFluid: true,
                    closeIcon: true,
                    closeIconClass: 'fa-light fa-xmark',
                    onOpenBefore: function () {
                        this.$el.addClass('delete_sub'); // Add custom class
                    },
                    content: msg,
                    buttons: {
                        cancel: {
                            text: 'Cancel',
                            btnClass: 'btn-cancel btn-secondary'
                        },
                        confirm: {
                            text: 'Confirm',
                            btnClass: 'btn-confirm btn-primary',
                            action: function () {
                                $.ajax({
                                    url: M.cfg.wwwroot + '/mod/pitchperfect/deletesub.php',
                                    data: {
                                        uid: user,  // Use userdata.cid instead of undefined cid
                                        cmid: cmid,  // Use userdata.cid instead of undefined cid
                                        cid: cid,  // Use userdata.cid instead of undefined cid
                                        sesskey: M.cfg.sesskey
                                    },
                                    dataType: 'json',
                                    success: function(data) {
                                        if(data.status === 'error'){
                                            $.alert('Please try again.');
                                        } else {
                                            $('.rowuser_'+data).remove();
                                        }
                                    },
                                    error: function(xhr, status, error) {
                                        console.log(xhr + '\n' + error + '\n' + status);
                                    }
                                });
                            }
                        }
                    }
                });
            });
        }
    };
});
