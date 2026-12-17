// scenario-story.js — Βήμα 2 οδηγού σεναρίου: ζωντανή προεπισκόπηση της υπόθεσης στην αναφορά
(() => {
  const storyInput   = document.getElementById('story-intro');
  const previewStory = document.getElementById('preview-story');
  if (!storyInput || !previewStory) return;

  const placeholder = 'Εδώ θα εμφανιστεί η εισαγωγή της υπόθεσης όπως θα τη διαβάσει ο παίκτης...';

  const sync = () => {
    const text = storyInput.value.trim();
    if (!text) {
      previewStory.textContent = placeholder;
      return;
    }
    previewStory.textContent = text.length > 220 ? text.slice(0, 220).trimEnd() + '…' : text;
  };

  storyInput.addEventListener('input', sync);
  sync();
})();