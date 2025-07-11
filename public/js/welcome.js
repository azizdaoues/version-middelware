document.querySelectorAll('.header-btn, .main-btn, .animated-btn').forEach(btn => {
    btn.addEventListener('click', function(e) {
        this.classList.remove('button-pulse'); // reset si déjà cliqué
        void this.offsetWidth; // force reflow pour relancer l'animation
        this.classList.add('button-pulse');
    });
});
