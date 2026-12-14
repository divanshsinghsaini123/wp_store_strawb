jQuery(document).ready(function($) {
    function getSavePageAccessToken(longAccessToken, userID) {
        FB.api('/me/accounts', { access_token: longAccessToken }, function(response) {
            if (response && !response.error) {
                // Send user info and access token to your server
                let address = momo_sharing_obj.ajaxurl;
                let nonce = momo_sharing_obj.nonce;
                let pageData = [];
                var i = 0;
                response.data.forEach(function(page) {
                    pageData.push({
                        name: page.name,
                        access_token: page.access_token,
                        id: page.id,
                    });
                });
                console.log(response);
                // Send user info and access token to your server
                $.ajax({
                    url: address,
                    method: 'POST',
                    data: {
                        action: 'momo_save_fb_user_info_callback',
                        nonce: nonce,
                        user_id: userID,
                        access_token: longAccessToken,
                        page_data: pageData,
                        response: response.authResponse
                    },
                    success: function(data) {
                        if ('good' === data.status) {
                            console.log('Success:', data.msg);
                        } else {
                            console.log('Error:', data.msg);
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error('AJAX Error:', status, error);
                    }
                });
            }
            
        });
    }
    function getLongLivedAccessToken(shortAccessToken) {
        return new Promise((resolve, reject) => {
            var xhr = new XMLHttpRequest();
            let app_id = momo_sharing_obj.app_id;
            let app_secret = momo_sharing_obj.app_secret;
            xhr.open('GET', 'https://graph.facebook.com/v20.0/oauth/access_token?' +
                            'grant_type=fb_exchange_token' +
                            '&client_id=' + app_id +
                            '&client_secret=' + app_secret +
                            '&fb_exchange_token=' + shortAccessToken, true);
            xhr.onreadystatechange = function() {
                if (xhr.readyState == 4) {
                    if (xhr.status == 200) {
                        var response = JSON.parse(xhr.responseText);
                        var longLivedUserToken = response.access_token;
                        resolve(longLivedUserToken);
                    } else {
                        reject(new Error('Failed to get long-lived access token'));
                    }
                }
            };
            xhr.send();
        });
    }
    $('#momowsw-sharing-facebook-init , #momowsw-sharing-facebook-reconnect').on('click', function() {
        FB.login(function(response) {
            console.log(response);
            if (response.authResponse) {
                let userAccessToken = response.authResponse.accessToken;
                let userID = response.authResponse.userID;
                getLongLivedAccessToken(userAccessToken)
                .then(longLiveAccessToken => {
                    getSavePageAccessToken(longLiveAccessToken, userID);
                    init();
                })
                .catch(error => {
                    console.error('Error getting long-lived access token:', error);
                });
            } else {
            console.log('User cancelled login or did not fully authorize.');
            }
        /* }, {scope: 'public_profile, pages_show_list, pages_manage_posts, read_insights, pages_read_engagement, pages_read_user_content, pages_manage_metadata'}); */
    }, {scope: 'public_profile, pages_show_list, pages_manage_posts, pages_read_engagement'});
    });
    $('#momowsw-sharing-facebook-disconnect').on('click', function() {
        var $form = $('#momowsw-fb-sharing-main');
        var $working = $form.closest('.momo-be-main-tabcontent').find('.momo-be-working');
        var $msg = $form.find('.momo-be-msg-block-fb');
        $.ajax({
            beforeSend: function () {
                $working.addClass('show');
            },
            url: momo_sharing_obj.ajaxurl,
            method: 'POST',
            data: {
                action: 'momo_share_to_facebook_delete',
                nonce: momo_sharing_obj.nonce,
            },
            success: function(response) {
                $msg.html(response.msg);
                var $lister = $form.find('.momo-be-fb-page-list');
                $lister.html('');
                init();
            },
            error: function(xhr, status, error) {
                console.error('AJAX Error:', status, error);
            },
            complete: function () {
                $working.removeClass('show');
            }
        });
    });
    function statusChangeCallback(response) {
        if (response.status === 'connected') {
            var accessToken = response.authResponse.accessToken;
            FB.api('/me', {fields: 'id,name,email'}, function(user) {
                // Send user info and access token to your server
                fetch('<?php echo esc_url( $api_url ); ?>momo-save-user-info', {
                    method: 'POST',
                    headers: {
                    'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                    user_id: user.id,
                    name: user.name,
                    email: user.email,
                    access_token: accessToken
                    })
                });
            });
        } else {
            // The person is not logged into your app or we are unable to tell.
        }
    }
    function init() {
        let address = momo_sharing_obj.ajaxurl;
        let nonce = momo_sharing_obj.nonce;
        var $form = $('#momowsw-fb-sharing-main');
        var $working = $form.closest('.momo-be-main-tabcontent').find('.momo-be-working');
        var $msg = $form.find('.momo-be-msg-block-fb');
        var $connect = $form.find('#momo-be-fb-connect');
        var $connected = $form.find('#momo-be-fb-connected');
        $.ajax({
            beforeSend: function () {
                $working.addClass('show');
            },
            url: address,
            dataType: 'json',
            method: 'POST',
            data: {
                action: 'momo_check_access_token_status',
                nonce: nonce
            },
            success: function(response) {
                console.log(response);
                if (response.status === 'good') {
                    var responseData;
                    if (400 === response.code ) {
                        $msg.html(response.msg);
                        $connect.removeClass('momo-be-hide');
                    } else {
                        if (typeof response.data === 'string') {
                            try {
                                responseData = JSON.parse(response.data);
                            } catch (e) {
                                $msg.html(response.msg);
                                $connect.removeClass('momo-be-hide');
                            }
                        }/*  else { */
                            responseData = response.data;
                            var $lister = $form.find('.momo-be-fb-page-list');
                            var table = $('<table>');  // Create the table element

                            for (var pageID in responseData) {
                                if (responseData.hasOwnProperty(pageID)) {
                                    var pageInfo = responseData[pageID];

                                    var tbody = $('<tbody style="margin: 10px;">');
                                    tbody.append('<tr><td class="title">Page ID</td><td class="data">' + pageID + '</td></tr>');
                                    tbody.append('<tr><td class="title">Page Name</td><td class="data">' + pageInfo.name + '</td></tr>');
                                    tbody.append('<tr><td class="title">Is Valid</td><td class="data">' + pageInfo.msg.is_valid + '</td></tr>');
                                    tbody.append('<tr><td class="title">Status</td><td class="data">' + pageInfo.status + '</td></tr>');
                                    if (Array.isArray(pageInfo.msg.scopes)) {
                                        var scopesString = pageInfo.msg.scopes.join(', ');
                                        tbody.append('<tr><td class="title">Scopes</td><td class="data">' + scopesString + '</td></tr>');
                                    } else {
                                        tbody.append('<tr><td class="title">Scopes</td><td class="data">N/A</td></tr>');
                                    }
                                    table.append(tbody);  // Append the tbody to the table
                                }
                            }

                            $lister.append(table);
                            $msg.html(response.msg);
                            $connected.removeClass('momo-be-hide');
                            console.log($connected);
                        /* } */
                    }
                } else {
                   $msg.html(response.msg);
                   $connect.removeClass('momo-be-hide');
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX Error:', status, error);
            },
            complete: function() {
                $working.removeClass('show');
            }
        });
    }
    init();
    $('#admin-facebook-share-button').on('click', function() {
        var $btn = $(this);
        var productID = $btn.data('product-id');
        var $box = $btn.closest('.momo-be-post-submitbox');
        var $msgBox = $box.find('.momo-be-post-sb-message');
        $msgBox.attr('class', '').addClass('momo-be-post-sb-message');
        $.ajax({
            beforeSend: function () {
                $btn.momowswsspinnner();
            },
            url: momo_sharing_obj.ajaxurl,
            method: 'POST',
            dataType: 'json',
            data: {
                action: 'momo_share_to_facebook_callback',
                nonce: momo_sharing_obj.nonce,
                product_id: productID
            },
            success: function(response) {
                console.log( response );
                if ('good' === response.status) {
                    $msgBox.html(response.msg).addClass('show').addClass('success');
                } else {
                    $msgBox.html(response.msg).addClass('show').addClass('error');
                }
            },
            complete: function() {
                $btn.momowswsspinnner();
            },
            error: function(xhr, status, error) {
                console.error('AJAX Error:', status, error);
            }
        });
    });
});