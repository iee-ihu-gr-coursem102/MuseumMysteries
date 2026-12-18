// scenario-story.js — Βήμα 2 οδηγού σεναρίου: ζωντανή προεπισκόπηση της υπόθεσης στην αναφορά
(() => {
  const storyInput   = document.getElementById('story-intro');
  const previewStory = document.getElementById('preview-story');
  const questionInput   = document.getElementById('story-question');
  const previewQuestion = document.getElementById('preview-question');

  const placeholder = 'Εδώ θα εμφανιστεί η εισαγωγή της υπόθεσης όπως θα τη διαβάσει ο παίκτης...';
  const questionPlaceholder = 'Ερώτηση υπόθεσης...';

  const syncStory = () => {
    if (!storyInput || !previewStory) return;
    const text = storyInput.value.trim();
    if (!text) {
      previewStory.textContent = storyPlaceholder;
      return;
    }
    previewStory.textContent = text.length > 220 ? text.slice(0, 220).trimEnd() + '…' : text;
  };

  const syncQuestion = () => {
    if (!questionInput || !previewQuestion) return;
    const text = questionInput.value.trim();
    previewQuestion.textContent = text || questionPlaceholder;
  };

  if (storyInput) storyInput.addEventListener('input', syncStory);
  if (questionInput) questionInput.addEventListener('input', syncQuestion);


  syncStory();
  syncQuestion();
  
})();