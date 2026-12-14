jQuery(document).ready(function($) {
    'use strict';
    var pagesData = momo_sharing_obj.pages_data;
    let address = momo_sharing_obj.ajaxurl;
    let nonce = momo_sharing_obj.nonce;
    var pages = [];
    pagesData.forEach(page => {
        let newPage = {
            id: page.id,
            name: page.name
        }
        pages.push(newPage);
    });
    const tabsTemplateSource = $("#tabs-template").html();
    const tabsTemplate = Handlebars.compile(tabsTemplateSource);
    $("#momo-fb-insights-tabs").html(tabsTemplate({ pages: pages }));

    $("#momo-fb-insights-tabs").tabs();

    pages.forEach(page => {
        fetchPageInfo(page.id);
        fetchPageMetrics(page.id);
        fetchPagePosts(page.id);
    });

    function fetchPageInfo(pageId) {
        $.ajax({
            url: address,
            dataType: 'json',
            data: {
                action: 'momo_fb_insights_fetch_page_info',
                nonce: nonce,
                page_id: pageId
            },
            method: 'POST',
            success: function(data) {
                const pageInfoTemplateSource = $("#page-info-template").html();
                const pageInfoTemplate = Handlebars.compile(pageInfoTemplateSource);
                $(`#${pageId} .page-info`).html(pageInfoTemplate(data.content));
            }
        });
    }

    function fetchPageMetrics(pageId) {
        $.ajax({
            url: address,
            dataType: 'json',
            data: {
                action: 'momo_fb_insights_fetch_page_metrics',
                nonce: nonce,
                page_id: pageId
            },
            method: 'POST',
            success: function(data) {
                const metrics = data.content.data.map(metric => ({
                    name: metric.name,
                    value: JSON.stringify(metric.values)
                }));
                if (metrics.length === 0) {
                    return;
                }
                $('#momo-fb-insights-tabs.ui-widget-content .page-metrics').css('display', 'block');
                const pageMetricsTemplateSource = $("#page-metrics-template").html();
                const pageMetricsTemplate = Handlebars.compile(pageMetricsTemplateSource);
                $(`#${pageId} .page-metrics`).html(pageMetricsTemplate({ metrics: metrics }));
            }
        });
    }

    let currentPage = 1;
    function fetchPagePosts(pageId, page) {
        const postsPerPage = 10;
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'momo_fb_insights_fetch_post_metrics',
                page: page,
                posts_per_page: postsPerPage,
                page_id: pageId,
                nonce: nonce,
            },
            success: function(response) {
                const data = JSON.parse(response);
                console.log(data); // Debugging: log the response data

                // Add pagination info to the data
                data.hasPrev = page > 1;
                data.prevPage = page - 1;
                data.hasNext = page < data.max_num_pages;
                data.nextPage = page + 1;
                data.pages = [];
                for (let i = 1; i <= data.max_num_pages; i++) {
                    data.pages.push({ page: i, active: i === page });
                }

                const postsTemplateSource = $("#posts-template").html();
                const postsTemplate = Handlebars.compile(postsTemplateSource);
                /* $("#posts-container").html(postsTemplate(data)); */
                $(`#${pageId} .page-posts`).html(postsTemplate(data));

                // Attach event handlers for pagination links
                $(".pagination-link").on("click", function(e) {
                    e.preventDefault();
                    const newPage = $(this).data("page");
                    fetchPosts(newPage);
                });
            },
            error: function(xhr, status, error) {
                console.error(`Error fetching posts: ${error}`);
            }
        });
    }
});