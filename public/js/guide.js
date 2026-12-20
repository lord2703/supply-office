// User guide page: search, and links that open a topic.
(function () {
    const search = document.getElementById('guideSearch');
    const topics = [...document.querySelectorAll('.guide-topic')];

    // Shows only the topics that contain every searched word.
    function applySearch() {
        const words = search.value.toLowerCase().split(/\s+/).filter(Boolean);
        topics.forEach(topic => {
            const text = topic.textContent.toLowerCase();
            topic.hidden = !words.every(word => text.includes(word));
        });
        document.querySelectorAll('.guide-part').forEach(part => {
            part.hidden = !part.querySelector('.guide-topic:not([hidden])');
            const intro = part.querySelector('.guide-intro');
            if (intro) intro.hidden = words.length > 0;
        });
        document.getElementById('guideNone').hidden = topics.some(topic => !topic.hidden);
    }

    // Opens the topic named in the address, such as /admin/guide#reports.
    function openLinked() {
        const topic = topics.find(t => '#' + t.id === location.hash);
        if (!topic) return;
        topic.open = true;
        topic.scrollIntoView();
    }

    search.addEventListener('input', applySearch);
    window.addEventListener('pageshow', applySearch);
    window.addEventListener('hashchange', openLinked);
    openLinked();
})();
