<?php
require_once '../includes/config.php';
requireAdmin('../index.php');
require_once '../includes/layout.php';
renderHeader('User Management', 'admin');
?>
<div class="d-flex justify-between align-center mb-3">
    <p style="color:var(--text-muted);font-size:13px">Manage admin and salesman accounts</p>
    <button class="btn btn-primary" onclick="openAdd()"><i class="fas fa-user-plus"></i> Add User</button>
</div>

<div class="card">
    <div class="card-header">
        <h3><i class="fas fa-users-cog" style="color:var(--green)"></i> System Users</h3>
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>#</th><th>Full Name</th><th>Username</th><th>Role</th><th>Phone</th><th>Last Login</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody id="usersTable"><tr><td colspan="8"><div class="loading"><i class="fas fa-spinner spinner"></i></div></td></tr></tbody>
        </table>
    </div>
</div>

<!-- Add/Edit User Modal -->
<div class="modal-overlay" id="userModal">
    <div class="modal">
        <div class="modal-header">
            <h4 id="userModalTitle"><i class="fas fa-user-plus"></i> Add User</h4>
            <button class="modal-close" onclick="closeModal('userModal')">&times;</button>
        </div>
        <form onsubmit="saveUser(event)">
            <div class="modal-body">
                <input type="hidden" id="user_id" name="id">
                <div class="form-row">
                    <div class="form-group">
                        <label>Full Name *</label>
                        <input type="text" class="form-control" name="full_name" id="u_fullname" required>
                    </div>
                    <div class="form-group">
                        <label>Username *</label>
                        <input type="text" class="form-control" name="username" id="u_username" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Role *</label>
                        <select class="form-select" name="role" id="u_role" required>
                            <option value="salesman">Salesman</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Phone</label>
                        <input type="text" class="form-control" name="phone" id="u_phone" placeholder="0300-0000000">
                    </div>
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" class="form-control" name="email" id="u_email">
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label id="passLabel">Password *</label>
                        <input type="password" class="form-control" name="password" id="u_pass" placeholder="Enter password">
                    </div>
                    <div class="form-group">
                        <label>Confirm Password</label>
                        <input type="password" class="form-control" name="password_confirm" id="u_pass2" placeholder="Re-enter password">
                    </div>
                </div>
                <div class="form-group">
                    <label>Status</label>
                    <select class="form-select" name="is_active" id="u_status">
                        <option value="1">Active</option>
                        <option value="0">Inactive</option>
                    </select>
                </div>
                <div class="alert alert-info" style="font-size:13px">
                    <i class="fas fa-info-circle"></i> <strong>Edit mode:</strong> Leave password blank to keep current password.
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" onclick="closeModal('userModal')">Cancel</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save User</button>
            </div>
        </form>
    </div>
</div>

<!-- Change Password Modal -->
<div class="modal-overlay" id="changePassModal">
    <div class="modal modal-sm">
        <div class="modal-header">
            <h4><i class="fas fa-key"></i> Change Password</h4>
            <button class="modal-close" onclick="closeModal('changePassModal')">&times;</button>
        </div>
        <div class="modal-body">
            <input type="hidden" id="cp_user_id">
            <p style="margin-bottom:12px">User: <strong id="cpUserName"></strong></p>
            <div class="form-group">
                <label>New Password *</label>
                <input type="password" class="form-control" id="cp_new" placeholder="New password">
            </div>
            <div class="form-group">
                <label>Confirm New Password *</label>
                <input type="password" class="form-control" id="cp_confirm" placeholder="Confirm password">
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-light" onclick="closeModal('changePassModal')">Cancel</button>
            <button class="btn btn-primary" onclick="doChangePassword()"><i class="fas fa-key"></i> Change Password</button>
        </div>
    </div>
</div>

<script>
function loadUsers() {
    $.get('../ajax/users.php', { action: 'list' }, function(data) {
        if (!data.users.length) {
            $('#usersTable').html('<tr><td colspan="8"><div class="empty-state"><i class="fas fa-users"></i><p>No users</p></div></td></tr>');
            return;
        }
        let html = data.users.map((u, i) => {
            const roleBadge = u.role === 'admin' ? '<span class="badge badge-danger">Admin</span>' : '<span class="badge badge-info">Salesman</span>';
            const statusBadge = u.is_active == 1 ? '<span class="badge badge-success">Active</span>' : '<span class="badge badge-secondary">Inactive</span>';
            const lastLogin = u.last_login ? new Date(u.last_login).toLocaleString('en-PK') : 'Never';
            return `<tr>
                <td>${i+1}</td>
                <td><strong>${esc(u.full_name)}</strong></td>
                <td>${esc(u.username)}</td>
                <td>${roleBadge}</td>
                <td>${esc(u.phone||'-')}</td>
                <td style="font-size:12px">${lastLogin}</td>
                <td>${statusBadge}</td>
                <td>
                    <button class="btn btn-warning btn-sm" onclick="editUser(${u.id})"><i class="fas fa-edit"></i></button>
                    <button class="btn btn-info btn-sm" onclick="openChangePass(${u.id},'${esc(u.full_name)}')"><i class="fas fa-key"></i></button>
                    ${u.id != <?= $_SESSION['user_id'] ?> ? `<button class="btn btn-danger btn-sm" onclick="Swal.fire({title:'Delete user?',text:'This action cannot be undone.',icon:'warning',showCancelButton:true,confirmButtonColor:'#e3342f',cancelButtonColor:'#6c757d',confirmButtonText:'Yes, delete!'}).then(r=>{if(r.isConfirmed)deleteUser(${u.id})})"><i class="fas fa-trash"></i></button>` : ''}
                </td>
            </tr>`;
        }).join('');
        $('#usersTable').html(html);
    }, 'json');
}

function openAdd() {
    $('#userModalTitle').html('<i class="fas fa-user-plus"></i> Add User');
    $('#user_id').val('');
    $('#u_fullname,#u_username,#u_phone,#u_email,#u_pass,#u_pass2').val('');
    $('#u_role').val('salesman');
    $('#u_status').val(1);
    openModal('userModal');
}

function editUser(id) {
    $.get('../ajax/users.php', { action: 'get', id }, function(data) {
        const u = data.user;
        $('#userModalTitle').html('<i class="fas fa-edit"></i> Edit User');
        $('#user_id').val(u.id);
        $('#u_fullname').val(u.full_name);
        $('#u_username').val(u.username);
        $('#u_role').val(u.role);
        $('#u_phone').val(u.phone||'');
        $('#u_email').val(u.email||'');
        $('#u_status').val(u.is_active);
        $('#u_pass,#u_pass2').val('');
        openModal('userModal');
    }, 'json');
}

function saveUser(e) {
    e.preventDefault();
    const pass = $('#u_pass').val();
    const pass2 = $('#u_pass2').val();
    if (pass && pass !== pass2) { toastr.error('Passwords do not match!'); return; }
    $.post('../ajax/users.php', $(e.target).serialize() + '&action=save', function(data) {
        if (data.success) { toastr.success(data.message); closeModal('userModal'); loadUsers(); }
        else toastr.error(data.message);
    }, 'json');
}

function deleteUser(id) {
    $.post('../ajax/users.php', { action: 'delete', id }, function(data) {
        if (data.success) { toastr.success(data.message); loadUsers(); }
        else toastr.error(data.message);
    }, 'json');
}

function openChangePass(id, name) {
    $('#cp_user_id').val(id);
    $('#cpUserName').text(name);
    $('#cp_new,#cp_confirm').val('');
    openModal('changePassModal');
}

function doChangePassword() {
    const newp = $('#cp_new').val();
    const conf = $('#cp_confirm').val();
    if (!newp) { toastr.error('Enter new password'); return; }
    if (newp !== conf) { toastr.error('Passwords do not match'); return; }
    $.post('../ajax/users.php', { action: 'change_password', id: $('#cp_user_id').val(), password: newp }, function(data) {
        if (data.success) { toastr.success(data.message); closeModal('changePassModal'); }
        else toastr.error(data.message);
    }, 'json');
}

function esc(s) { return String(s||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;'); }
loadUsers();
</script>
<?php renderFooter(); ?>