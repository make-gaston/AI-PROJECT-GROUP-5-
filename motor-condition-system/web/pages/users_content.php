<section class="grid gap-4 lg:grid-cols-2">
  <article class="panel p-5"><p class="eyebrow">ADMINISTRATION</p><h2 class="text-lg font-semibold mt-1">Create user</h2>
    <form id="user-form" class="space-y-3 mt-4"><label class="block">Username<input class="field mt-1" name="username" required maxlength="80"></label>
      <label class="block">Temporary password<input class="field mt-1" name="password" type="password" required minlength="12"></label>
      <label class="block">Role<select class="field mt-1" name="role"><option value="operator">Operator</option><option value="admin">Admin</option></select></label>
      <button class="button" type="submit">Create account</button></form>
  </article>
  <article class="panel p-5" id="edit-user-panel" hidden><p class="eyebrow">ACCOUNT CREDENTIALS</p><h2 class="text-lg font-semibold mt-1">Edit user</h2>
    <form id="edit-user-form" class="space-y-3 mt-4">
      <input type="hidden" name="id">
      <label class="block">Username<input class="field mt-1" name="username" required minlength="3" maxlength="80"></label>
      <label class="block">New password <span class="muted text-sm">(leave blank to keep current)</span><input class="field mt-1" name="password" type="password" minlength="12" autocomplete="new-password"></label>
      <label class="block">Role<select class="field mt-1" name="role"><option value="operator">Operator</option><option value="admin">Admin</option></select></label>
      <div class="flex gap-2"><button class="button" type="submit">Save changes</button><button class="button button-muted" id="cancel-edit" type="button">Cancel</button></div>
    </form>
  </article>
  <article class="panel p-5 lg:col-span-2"><p class="eyebrow">USER ACCOUNTS</p><div id="user-list" class="mt-4 muted">Loading…</div></article>
</section>
