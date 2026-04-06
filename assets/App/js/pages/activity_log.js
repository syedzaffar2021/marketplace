$(function () {
  'use strict';

  const baseUrl = (window.site?.base_url || '/').replace(/\/+$/, '');

  $('#tblActivityLog').DataTable({
    ajax: `${baseUrl}/activity-log/data`,
    pageLength: 25,
    order: [[0, 'desc']],
    columns: [
      {
        data: 'created_at',
        render: (value) => value ? formatDateBySetting(value) : '',
      },
      {
        data: 'action',
        render: (value) => `<span class="badge bg-gray-200 text-dark border">${value || ''}</span>`,
      },
      {
        data: 'description',
        render: (value) => value || '',
      },
      {
        data: 'actor_label',
        render: (value) => value || 'System',
      },
    ],
  });
});
