const usersBody = document.querySelector('#usersTable tbody'); 
const uForm = document.querySelector('#userForm');
const uModal = document.getElementById('userModal');
const uTitle = document.getElementById('userModalTitle');

// Load all users and render table
async function loadUsers() {
  try {
    const res = await fetch('../api/users.php');
    const data = await res.json();

    if (!data || !data.length) {
      usersBody.innerHTML = '<tr class="no-users-row"><td colspan="4">No users found</td></tr>';
      return;
    }

    usersBody.innerHTML = data.map((u, index) => `
      <tr>
        <td>${index + 1}</td> <!-- Serial number -->
        <td>${u.username}</td>
        <td>${u.role}</td>
        <td>
          <button class="btn" onclick='editUser(${JSON.stringify(u).replace(/'/g,"&#39;")})'>Edit</button>
          <button class="btn danger" onclick="delUser(${u.id})">Delete</button>
        </td>
      </tr>
    `).join('');

  } catch (err) {
    console.error('Error loading users:', err);
    usersBody.innerHTML = '<tr class="no-users-row"><td colspan="4">Error loading users</td></tr>';
  }
}

// Open modal to edit user
function editUser(u) {
  uTitle.textContent = 'Edit User';
  uForm.u_id.value = u.id;
  uForm.u_username.value = u.username;
  uForm.u_role.value = u.role;
  uForm.u_password.value = '';
  uModal.classList.add('show');
}

// Handle add/edit form submission
uForm?.addEventListener('submit', async (e) => {
  e.preventDefault();
  const fd = new FormData(uForm);

  try {
    const res = await fetch('../api/users.php', { method: 'POST', body: fd });
    const data = await res.json();

    if (data.error) return alert(data.error);

    uModal.classList.remove('show');
    uForm.reset();
    uTitle.textContent = 'Add User';
    loadUsers();

  } catch (err) {
    console.error('Error saving user:', err);
    alert('Error saving user.');
  }
});

// Delete user
async function delUser(id) {
  if (!confirm('Delete user?')) return;

  try {
    const res = await fetch('../api/users.php', {
      method: 'DELETE',
      headers: { 'Content-Type':'application/json' },
      body: JSON.stringify({ id })
    });
    const data = await res.json();

    if (data.error) return alert(data.error);
    loadUsers();

  } catch (err) {
    console.error('Error deleting user:', err);
    alert('Error deleting user.');
  }
}


// Initial load
loadUsers();
