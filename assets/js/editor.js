document.addEventListener('DOMContentLoaded', () => {
  const editor = document.querySelector('textarea[name="content"]');
  if (!editor) return;

  editor.setAttribute('rows', '12');
});