wp.plugins.registerPlugin('myplugin-sidebar', {
    render: function () {
        return wp.element.createElement(
            wp.editPost.PluginDocumentSettingPanel,
            {
                title: 'Custom Actions',
                icon: 'admin-generic',
            },
            wp.element.createElement(
                'button',
                {
                    className: 'components-button is-primary',
                    onClick: function () {
                        alert('Custom Button Clicked!');
                    },
                },
                'Share on Facebook'
            )
        );
    },
    icon: 'admin-generic',
});
