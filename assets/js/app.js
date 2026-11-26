(async function init() {
    const isPublicRating = window.location.hash.startsWith('#/rating/');
    const isAuth = !isPublicRating && await auth.check();

    if (isAuth) {
        sidebar.render();
        header.render();
        header.startNotificationPolling();
    }

    router.handleRoute();
})();
