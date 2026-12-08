<?php
require_once __DIR__ . '/inc.php';
admin_require();
$db = get_db();
$rows = $db->query('SELECT * FROM conversations ORDER BY id DESC')->fetchAll();

function fmt_when2(?string $iso): string
{
    if (!$iso) return '—';
    $ts = strtotime($iso);
    return $ts ? date('M j, H:i', $ts) : '—';
}

admin_head('conversations', 'Conversations');
?>
<link
    rel="stylesheet"
    href="https://cdn.datatables.net/2.3.2/css/dataTables.dataTables.min.css"
>

<link
    rel="stylesheet"
    href="https://cdn.datatables.net/buttons/3.2.3/css/buttons.dataTables.min.css"
>
<link
    rel="stylesheet"
    href="https://cdn.datatables.net/responsive/3.0.5/css/responsive.dataTables.min.css"
>
<style>
    #conversationTable {
    width: 100% !important;
}

.dataTables_wrapper {
    width: 100%;
    overflow-x: hidden;
}

/* Top controls */
.dt-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 15px;
    flex-wrap: wrap;
}

/* Bottom controls */
.dt-bottom {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-top: 15px;
    flex-wrap: wrap;
}

/* Buttons */
.dt-button {
    border-radius: 6px !important;
    padding: 7px 14px !important;
}

/* Search */
.dt-search input {
    border: 1px solid #ddd !important;
    border-radius: 6px !important;
    padding: 7px 10px !important;
}

/* Table */
#conversationTable th,
#conversationTable td {
    vertical-align: middle;
}

/* Open button */
.ad-open-btn {
    display: inline-block;
    padding: 6px 12px;
    border-radius: 5px;
    text-decoration: none;
    white-space: nowrap;
}

/* Mobile */
@media (max-width: 768px) {

    .dt-top,
    .dt-bottom {
        flex-direction: column;
        align-items: stretch;
    }

    .dt-buttons {
        display: flex;
        flex-wrap: wrap;
        gap: 5px;
    }

    .dt-button {
        margin: 0 !important;
    }

}
</style>
<div class="container mt-5">

    <h2 class="mb-4">Users List</h2>

    <div class="card">
        <div class="card-body">
            <table id="conversationTable" class="display nowrap" style="width:100%">
    <thead>
        <tr>
            <th>Name</th>
            <th>Email / Mobile</th>
            <th>Phone</th>
            <th>Location</th>
            <th>ISP</th>
            <th>Device</th>
            <th>Source</th>
            <th>Status</th>
            <th>When</th>
            <th>Action</th>
        </tr>
    </thead>

    <tbody>
        <?php if (!$rows): ?>

            <tr>
                <td colspan="10">No conversations yet.</td>
            </tr>

        <?php else: ?>

            <?php foreach ($rows as $c): ?>

                <?php
                    $act = is_recent_active(
                        $c['updated_at'] ?: $c['created_at']
                    );

                    $src = $c['source'] ?? 'chat';
                ?>

                <tr>

                    <!-- Name -->
                    <td>
                        <span
                            class="ad-dot <?= $act ? 'green' : 'idle' ?>"
                            title="<?= $act ? 'Active now' : 'Idle' ?>">
                        </span>

                        <?= e($c['name']) ?>
                    </td>

                    <!-- Email -->
                    <td>
                        <?= e($c['email']) ?>
                    </td>

                    <!-- Phone -->
                    <td>
                        <?= e($c['phone']) ?>
                    </td>

                    <!-- Location -->
                    <td>
                        <?= e($c['location'] ?: '—') ?>
                    </td>

                    <!-- ISP -->
                    <td>
                        <?= e($c['isp'] ?: '—') ?>
                    </td>

                    <!-- Device -->
                    <td>
                        <?= e(
                            trim(
                                $c['device'] . ' · ' . $c['os'],
                                ' ·'
                            )
                        ) ?>
                    </td>

                    <!-- Source -->
                    <td>
                        <span
                            class="ad-src <?= $src === 'lead' ? 'lead' : 'chat' ?>"
                            data-testid="source-<?= (int)$c['id'] ?>">

                            <?= $src === 'lead' ? 'Lead' : 'Chat' ?>

                        </span>
                    </td>

                    <!-- Status -->
                    <td>
                        <span class="ad-badge <?= $act ? 'open' : '' ?>">
                            <?= $act ? 'Active' : 'Idle' ?>
                        </span>
                    </td>

                    <!-- When -->
                    <td class="ad-nowrap">
                        <?= e(fmt_when2($c['created_at'])) ?>
                    </td>

                    <!-- Action -->
                    <td>
                        <a
                            href="conversation.php?id=<?= (int)$c['id'] ?>"
                            class="ad-open-btn"
                            data-testid="open-conv-<?= (int)$c['id'] ?>">
                            Open
                        </a>
                    </td>

                </tr>

            <?php endforeach; ?>

        <?php endif; ?>
    </tbody>
</table>

        </div>
    </div>

</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

<script src="https://cdn.datatables.net/2.3.2/js/dataTables.min.js"></script>

<!-- Buttons -->
<script src="https://cdn.datatables.net/buttons/3.2.3/js/dataTables.buttons.min.js"></script>

<script src="https://cdn.datatables.net/buttons/3.2.3/js/buttons.html5.min.js"></script>

<script src="https://cdn.datatables.net/buttons/3.2.3/js/buttons.print.min.js"></script>

<!-- Responsive -->
<script src="https://cdn.datatables.net/responsive/3.0.5/js/dataTables.responsive.min.js"></script>

<!-- Excel -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>

<!-- PDF -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.20/pdfmake.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.20/vfs_fonts.js"></script>

<script>

$(document).ready(function () {

    $('#conversationTable').DataTable({

        pageLength: 50,
        bSort: false,
        dom: 'Bfrtip',
        scrollX: false,
        scrollY: 700,
        buttons: [ 

            {
                extend: 'excelHtml5',
                text: 'Export Excel',
                title: 'Users'
            },

            {
                extend: 'pdfHtml5',
                text: 'Export PDF',
                title: 'Users',
                orientation: 'landscape',
                pageSize: 'A4'
            },

            {
                extend: 'print',
                text: 'Print'
            }

        ]

    });

});

</script> 
<?php admin_foot(); ?>