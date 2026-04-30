<!-- USERS TAB -->
<div id="users" class="tab-content <?= $activeTab === 'users' ? 'active' : ''; ?>">

    <?php
    $total_users    = count($users_list);
    $active_users   = count(array_filter($users_list, fn($u) =>  $u['is_active']));
    $admin_users    = count(array_filter($users_list, fn($u) =>  $u['role'] === 'admin'));
    $inactive_users = $total_users - $active_users;
    ?>

    <!-- ── Stat cards ─────────────────────────────────────── -->
    <div class="users-stats-grid">
        <div class="users-stat-card users-stat-teal">
            <div class="users-stat-icon usi-teal"><i class="fas fa-users"></i></div>
            <div>
                <div class="users-stat-number"><?= $total_users; ?></div>
                <div class="users-stat-label">Total Accounts</div>
            </div>
        </div>
        <div class="users-stat-card users-stat-green">
            <div class="users-stat-icon usi-green"><i class="fas fa-user-check"></i></div>
            <div>
                <div class="users-stat-number unum-green"><?= $active_users; ?></div>
                <div class="users-stat-label">Active</div>
            </div>
        </div>
        <div class="users-stat-card users-stat-amber">
            <div class="users-stat-icon usi-amber"><i class="fas fa-shield-alt"></i></div>
            <div>
                <div class="users-stat-number unum-amber"><?= $admin_users; ?></div>
                <div class="users-stat-label">Administrators</div>
            </div>
        </div>
        <div class="users-stat-card users-stat-red">
            <div class="users-stat-icon usi-red"><i class="fas fa-user-slash"></i></div>
            <div>
                <div class="users-stat-number unum-red"><?= $inactive_users; ?></div>
                <div class="users-stat-label">Inactive</div>
            </div>
        </div>
    </div>

    <!-- ── Search / filter ────────────────────────────────── -->
    <div class="search-filter-container">
        <div class="search-bar">
            <i class="fas fa-search"></i>
            <input type="text" id="usersSearch" placeholder="Search by name or email…" oninput="filterUsersTable()">
        </div>
        <div class="filter-options">
            <select id="usersRoleFilter" onchange="filterUsersTable()">
                <option value="all">All Roles</option>
                <option value="user">Users only</option>
                <option value="admin">Admins only</option>
            </select>
            <select id="usersStatusFilter" onchange="filterUsersTable()">
                <option value="all">All Statuses</option>
                <option value="1">Active</option>
                <option value="0">Inactive</option>
            </select>
            <button class="btn-clear-filters" onclick="clearUsersFilters()">
                <i class="fas fa-times"></i> Clear
            </button>
        </div>
    </div>

    <!-- ── Table ──────────────────────────────────────────── -->
    <div class="users-table-wrap">
        <table class="users-table" id="usersTable">
            <thead>
                <tr>
                    <th class="col-avatar"></th>
                    <th>User</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>❤️ Saved</th>
                    <th>Joined</th>
                    <th class="col-actions">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php
            $avatarPalette = ['#6366f1','#0ea5a4','#f59e0b','#ef4444','#8b5cf6','#ec4899','#14b8a6','#f97316'];
            foreach ($users_list as $u):
                $words    = explode(' ', trim($u['name']));
                $initials = strtoupper(substr($words[0], 0, 1) . (isset($words[1]) ? substr($words[1], 0, 1) : ''));
                $aColor   = $avatarPalette[abs(crc32($u['email'])) % count($avatarPalette)];
            ?>
            <tr class="user-row <?= !$u['is_active'] ? 'user-row--inactive' : ''; ?>"
                data-name="<?= strtolower(htmlspecialchars($u['name'])); ?>"
                data-email="<?= strtolower(htmlspecialchars($u['email'])); ?>"
                data-role="<?= $u['role']; ?>"
                data-active="<?= (int)$u['is_active']; ?>">

                <td class="col-avatar">
                    <div class="user-avatar" style="background:<?= $aColor; ?>"><?= $initials; ?></div>
                </td>
                <td>
                    <div class="user-name-cell">
                        <span class="user-fullname"><?= htmlspecialchars($u['name']); ?></span>
                        <span class="user-email-sub"><?= htmlspecialchars($u['email']); ?></span>
                    </div>
                </td>
                <td>
                    <?php if ($u['role'] === 'admin'): ?>
                        <span class="ubadge ubadge-admin"><i class="fas fa-shield-alt"></i> Admin</span>
                    <?php else: ?>
                        <span class="ubadge ubadge-user"><i class="fas fa-user"></i> User</span>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if ($u['is_active']): ?>
                        <span class="ubadge ubadge-active">● Active</span>
                    <?php else: ?>
                        <span class="ubadge ubadge-inactive">● Inactive</span>
                    <?php endif; ?>
                </td>
                <td class="user-fav-count"><?= (int)$u['fav_count']; ?></td>
                <td class="user-joined"><?= date('d M Y', strtotime($u['created_at'])); ?></td>
                <td class="col-actions">
                    <div class="user-actions">

                        <button class="uact-btn uact-edit"
                            onclick="openUserEditModal(<?= htmlspecialchars(json_encode([
                                'id'       => (int)$u['id'],
                                'name'     => $u['name'],
                                'email'    => $u['email'],
                                'role'     => $u['role'],
                                'color'    => $aColor,
                                'initials' => $initials,
                            ]), ENT_QUOTES); ?>)"
                            title="Edit user">
                            <i class="fas fa-pen"></i> Edit
                        </button>

                        <?php if ($u['email'] !== $_SESSION['email']): ?>
                        <form method="POST" style="display:contents;"
                              onsubmit="return confirm('<?= $u['is_active'] ? 'Deactivate' : 'Activate'; ?> this user?');">
                            <input type="hidden" name="toggle_user_status" value="1">
                            <input type="hidden" name="user_id" value="<?= (int)$u['id']; ?>">
                            <button type="submit"
                                class="uact-btn <?= $u['is_active'] ? 'uact-deactivate' : 'uact-activate'; ?>"
                                title="<?= $u['is_active'] ? 'Deactivate' : 'Activate'; ?>">
                                <i class="fas <?= $u['is_active'] ? 'fa-ban' : 'fa-check-circle'; ?>"></i>
                                <?= $u['is_active'] ? 'Deactivate' : 'Activate'; ?>
                            </button>
                        </form>
                        <?php endif; ?>

                        <?php if ($u['role'] !== 'admin' && $u['is_active']): ?>
                        <form method="POST" style="display:contents;"
                              onsubmit="return confirm('Browse as <?= htmlspecialchars(addslashes($u['name'])); ?>?');">
                            <input type="hidden" name="impersonate_user" value="1">
                            <input type="hidden" name="user_id" value="<?= (int)$u['id']; ?>">
                            <button type="submit" class="uact-btn uact-impersonate" title="View site as this user">
                                <i class="fas fa-user-secret"></i> View as
                            </button>
                        </form>
                        <?php endif; ?>

                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>

        <?php if (empty($users_list)): ?>
        <div class="users-empty">
            <i class="fas fa-users"></i>
            No users found.
        </div>
        <?php endif; ?>
    </div>

</div>

<!-- ── USER EDIT MODAL ─────────────────────────────────────── -->
<div id="userEditModal" class="modal-overlay" onclick="if(event.target===this)closeUserEditModal()">
    <div class="modal umodal">

        <div class="user-modal-header">
            <div id="editModalAvatar" class="user-avatar user-avatar--lg">AB</div>
            <div class="umodal-header-text">
                <div id="editModalName" class="umodal-username"></div>
                <div id="editModalEmail" class="umodal-useremail"></div>
            </div>
            <button onclick="closeUserEditModal()" class="modal-close-x">×</button>
        </div>

        <form method="POST" id="userEditForm" class="umodal-form">
            <input type="hidden" name="save_user" value="1">
            <input type="hidden" name="user_id" id="editUserId">

            <div class="uform-group">
                <label class="uform-label"><i class="fas fa-user"></i> Full Name</label>
                <input type="text" name="user_name" id="editUserName" class="uform-input"
                       required oninput="syncModalPreview()">
            </div>
            <div class="uform-group">
                <label class="uform-label"><i class="fas fa-envelope"></i> Email</label>
                <input type="email" name="user_email" id="editUserEmail" class="uform-input"
                       required oninput="syncModalPreview()">
            </div>
            <div class="uform-group">
                <label class="uform-label"><i class="fas fa-shield-alt"></i> Role</label>
                <select name="user_role" id="editUserRole" class="uform-input">
                    <option value="user">👤 User</option>
                    <option value="admin">🛡️ Admin</option>
                </select>
            </div>
            <div class="uform-group">
                <label class="uform-label">
                    <i class="fas fa-lock"></i> New Password
                    <span class="uform-hint">(blank = keep current)</span>
                </label>
                <div class="uform-pw-wrap">
                    <input type="password" name="user_password" id="editUserPassword"
                           class="uform-input uform-input--pw"
                           placeholder="••••••••" autocomplete="new-password">
                    <button type="button" class="uform-pw-toggle" onclick="toggleUserPw()">
                        <i class="fas fa-eye" id="userPwIcon"></i>
                    </button>
                </div>
            </div>

            <div class="uform-actions">
                <button type="submit" class="uform-btn-save">
                    <i class="fas fa-save"></i> Save Changes
                </button>
                <button type="button" class="uform-btn-cancel" onclick="closeUserEditModal()">
                    Cancel
                </button>
            </div>
        </form>

    </div>
</div>

