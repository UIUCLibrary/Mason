document.querySelectorAll('.mason-lightbox').forEach(function (block) {
    const dialog = block.querySelector('dialog');
    if (!dialog || !dialog.showModal) {
        return;
    }

    const image = new Image();
    dialog.appendChild(image);
    dialog.querySelector('button').addEventListener('click', function () {
        dialog.close();
    });
    dialog.addEventListener('close', function () {
        if (!dialog.open) {
            image.removeAttribute('src');
        }
    });

    block.querySelectorAll('.mason-lightbox-open').forEach(function (link) {
        link.setAttribute('aria-haspopup', 'dialog');
        link.addEventListener('click', function (event) {
            if (event.defaultPrevented || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) {
                return;
            }
            event.preventDefault();
            image.alt = link.querySelector('img').alt;
            image.src = link.href;
            dialog.showModal();
        });
    });
});
