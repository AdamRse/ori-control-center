// Design viewer: scales each fixed-size iframe (1440 / 820 / 390 px) to its frame width.
export default function designs(root) {
    const frames = root.querySelectorAll('[data-frame]');

    const observer = new ResizeObserver((entries) => {
        for (const { target } of entries) {
            const iframe = target.querySelector('iframe');
            iframe.style.transform = `scale(${target.clientWidth / Number(target.dataset.width)})`;
        }
    });

    frames.forEach((frame) => observer.observe(frame));
}
