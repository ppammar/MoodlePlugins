define(['core/user'], function(User) {
    return {
        init: function() {
            User.get_user().then(function(user) {
                if (user.roles && user.roles.includes('student')) {
                    document.querySelectorAll('a.tag, .tag_list, .course-tags, .tag_box')
                        .forEach(function(el) {
                            el.style.display = 'none';
                        });
                }
            });
        }
    };
});

