/* Navigasi halaman. */
'use strict';
function route() {
  leaveExam(); sweepExpired(); document.documentElement.dataset.theme = db.theme;
  if ($('#dlg').open) $('#dlg').close();
  let [page, arg] = location.hash.replace(/^#\//, '').split('/');
  const u = me();
  if (!u) { if (page !== 'login') history.replaceState(null, '', '#/login'); page = 'login'; }
  else if (u.must && page !== 'akun') { history.replaceState(null, '', '#/akun'); page = 'akun'; }
  else if (!Object.hasOwn(P, page) || page === 'login' || (page.startsWith('admin-') && u.role !== 'admin')) { history.replaceState(null, '', '#/dashboard'); page = 'dashboard'; }
  P[page](arg); scrollTo(0, 0);
}
addEventListener('hashchange', route);
addEventListener('pagehide', () => { if (X) { tickExam(); save(); } });
load(); prepareDates(); route();
