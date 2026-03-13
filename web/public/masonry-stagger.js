// Minimal shim so existing calls do not break; full logic kept in original file.
class MasonryStagger {
  constructor(container, _options = {}) {
    this.container = container;
  }
}

document.addEventListener("DOMContentLoaded", () => {
  const containers = document.querySelectorAll(".masonry-stagger");
  containers.forEach((container) => {
    // eslint-disable-next-line no-new
    new MasonryStagger(container);
  });
});

