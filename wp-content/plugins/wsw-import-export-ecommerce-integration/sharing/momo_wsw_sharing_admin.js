jQuery(document).ready(function($) {
    $('#momowsw-sharing-facebook-init, #momowsw-sharing-facebook-reconnect').on('click', function() {
        var origin = momo_sharing_obj.origin;
        var url = momo_sharing_obj.rest_uri + 'login';
        var name = 'Facebook Login';
        var location = encodeURI(window.location.protocol + '//' + window.location.hostname);
        window.open(url + '?origin=' + origin + '&location=' + location, name, "width=650,height=900,scrollbars=yes,toolbar=no,status=no,resizable=no,menubar=no,location=no,directories=no,top=20,left=20");
    });
    window.addEventListener('message', function (e) {
        if (e.origin === origin) {
            try {
                var data = e.data;
                if (data.status === 'success') {
                    var accessToken = data.access_token;
                    var pages = data.pages;
                    var userID = data.user_id;
                    console.log('Access Token:', accessToken);
                    console.log('Pages:', pages);
                    saveAccessTokenAndPages(accessToken, pages, userID);
                } else {
                    console.error('Error:', data.message);
                }
            } catch (error) {
                console.error('Error parsing message data:', error);
            }
        } else {
            console.warn('Origin not allowed:', e.origin);
        }
    });
    function saveAccessTokenAndPages(longAccessToken, pageData, userID) {
        let address = momo_sharing_obj.ajaxurl;
        let nonce = momo_sharing_obj.nonce;
        $.ajax({
            url: address,
            method: 'POST',
            data: {
                action: 'momo_save_fb_user_info_callback',
                nonce: nonce,
                user_id: userID,
                access_token: longAccessToken,
                page_data: pageData,
                /* response: response.authResponse */
            },
            success: function(data) {
                if ('good' === data.status) {
                    console.log('Success:', data.msg);
                } else {
                    console.log('Error:', data.msg);
                }
            },
            complete: function () {
                init();
            },
            error: function(xhr, status, error) {
                console.error('AJAX Error:', status, error);
            }
        });
    }
    function init() {
        $('#momo-be-fb-insights-tabs').tabs();
        let address = momo_sharing_obj.ajaxurl;
        let nonce = momo_sharing_obj.nonce;
        var $form = $('#momowsw-fb-sharing-main');
        var $working = $form.closest('.momo-be-main-tabcontent').find('.momo-be-working');
        var $msg = $form.find('.momo-be-msg-block');
        var $connect = $form.find('#momo-be-fb-connect');
        var $connected = $form.find('#momo-be-fb-connected');
        var $disconnect = $form.find('#momo-be-fb-disconnect');
        var $reconnect = $form.find('#momowsw-sharing-facebook-reconnect');
        $disconnect.addClass('momo-be-hide');
        $reconnect.addClass('momo-be-hide');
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
                            $lister.html('');
                            for (var pageID in responseData) {
                                if (responseData.hasOwnProperty(pageID)) {
                                    var table = $('<div class="data-grid">');  // Create the table element
                                    var pageInfo = responseData[pageID];

                                    var tbody = $('<div class="data-grid-row">');
                                    tbody.append('<div class="data-row"><div class="data-label">Page ID</div><div class="data-value">' + pageID + '</div></div>');
                                    tbody.append('<div class="data-row"><div class="data-label">Page Name</div><div class="data-value">' + pageInfo.name + '</div></div>');
                                    tbody.append('<div class="data-row"><div class="data-label">Valid</div><div class="data-value"><span class="status-badge">' + pageInfo.msg.is_valid + '</span></div></div>');
                                    tbody.append('<div class="data-row"><div class="data-label">Status</div><div class="data-value"><span class="status-badge">' + pageInfo.status + '</span></div></div>');
                                    if (Array.isArray(pageInfo.msg.scopes)) {
                                        var scopes = pageInfo.msg.scopes;
                                        /* var scopesString = pageInfo.msg.scopes.join(', '); */
                                        var scopesString = scopes.map(scope => `<li class="scope-tag">${scope}</li>`).join("");
                                        tbody.append('<div class="data-row"><div class="data-label">Scopes</div><div class="data-value"><ul class="scopes-list">' + scopesString + '</ul></div></div>');
                                    } else {
                                        tbody.append('<div class="data-row"><div class="data-label">Scopes</div><div class="data-value">N/A</div></div>');
                                    }
                                    table.append(tbody);  // Append the tbody to the table

                                    $lister.append(table);
                                }
                            }

                            
                            $msg.html(response.msg);
                            $connect.addClass('momo-be-hide');
                            $connected.removeClass('momo-be-hide');
                            $reconnect.removeClass('momo-be-hide');
                            $disconnect.removeClass('momo-be-hide');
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
        getPostsInsights();
    }
    init();
    function getPostsInsights() {
        let address = momo_sharing_obj.ajaxurl;
        let nonce = momo_sharing_obj.nonce;
        var $holder = $('#momowsw-fb-insights-main').find('.momo-be-section');
        $.ajax({
            url: address,
            method: 'POST',
            dataType: 'json',
            data: {
                action: 'momo_get_posts_insights',
                nonce: nonce,
                /* response: response.authResponse */
            },
            success: function(data) {
                console.log(data);
                if ('good' === data.status) {
                    $holder.html(data.content);
                } else {
                    console.log('Error:', data.content);
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX Error:', status, error);
            }
        });
    }
    $('#momowsw-sharing-facebook-disconnect').on('click', function() {
        var $disconnect = $(this);
        var $form = $('#momowsw-fb-sharing-main');
        var $working = $form.closest('.momo-be-main-tabcontent').find('.momo-be-working');
        var $msg = $form.find('.momo-be-msg-block');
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
                $disconnect.addClass('momo-be-hide');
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