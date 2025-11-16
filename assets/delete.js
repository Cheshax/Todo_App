document.addEventListener('DOMContentLoaded', function () {
  const deleteButtons = document.querySelectorAll('.confirm-delete');
  const confirmDeleteBtn = document.getElementById('confirmDeleteBtn');
  const deleteItemName = document.getElementById('deleteItemName');

  deleteButtons.forEach(btn => {
    btn.addEventListener('click', function (e) {
      e.preventDefault();
      const id = this.getAttribute('data-id');
      const name = this.getAttribute('data-name');

      // Set modal content
      if (deleteItemName) deleteItemName.textContent = name;

      // Set the delete button href
      if (confirmDeleteBtn) {
        confirmDeleteBtn.href = '?delete=' + encodeURIComponent(id);
      }

      // Show modal
      const modal = new bootstrap.Modal(document.getElementById('deleteConfirmModal'));
      modal.show();
    });
  });
});
