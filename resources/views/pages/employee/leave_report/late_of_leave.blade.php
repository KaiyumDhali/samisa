```blade
<x-default-layout>

    <style>
        /* ---------- Late of Leave page ---------- */
        .lol-subtitle { color: #7e8299; font-size: 13px; margin-top: 2px; }

        .lol-rule { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
        .lol-rule .lol-rule-label { font-weight: 600; color: #5e6278; margin-right: 4px; }
        .lol-pill { display: inline-flex; align-items: center; gap: 6px; padding: 5px 12px; border-radius: 20px;
            background: #f5f8fa; color: #3f4254; font-size: 12.5px; font-weight: 600; }
        .lol-pill.primary { background: #fff4de; color: #b97600; }
        .lol-pill.salary { background: #ffe2e5; color: #c0213a; }

        .lol-filter { display: flex; flex-wrap: wrap; align-items: flex-end; gap: 12px; }
        .lol-filter .lol-field { min-width: 130px; }
        .lol-filter label { font-size: 12px; font-weight: 600; color: #7e8299; margin-bottom: 4px; display: block; }

        .lol-stats { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; }
        @media (max-width: 767px) { .lol-stats { grid-template-columns: repeat(2, 1fr); } }
        .lol-stat { border: 1px solid #eff2f5; border-radius: 10px; padding: 12px 16px; background: #fff; }
        .lol-stat .n { font-size: 22px; font-weight: 700; line-height: 1.1; color: #181c32; }
        .lol-stat .t { font-size: 12px; color: #7e8299; margin-top: 2px; }
        .lol-stat.warn .n { color: #f1a30a; }
        .lol-stat.ok .n { color: #17a673; }
        .lol-stat.due .n { color: #e0334c; }

        .lol-toolbar { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; }
        .lol-toolbar .left, .lol-toolbar .right { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; }

        #late_of_leave thead th { font-size: 11.5px; letter-spacing: .3px; color: #7e8299; background: #f9fafb;
            white-space: nowrap; vertical-align: middle; border-bottom: 1px solid #eff2f5 !important; }
        #late_of_leave thead th small { display: block; font-weight: 500; text-transform: none; letter-spacing: 0; color: #a1a5b7; }
        #late_of_leave tbody td { vertical-align: middle; border-color: #f1f1f4; }
        #late_of_leave tbody tr.lol-has-late { background: #fffdf5; }
        #late_of_leave tbody tr.lol-no-late td { color: #a1a5b7; }
        .lol-emp .name { font-weight: 600; color: #181c32; }
        .lol-emp .code { font-size: 12px; color: #a1a5b7; }
        .lol-warn { display: inline-block; margin-top: 4px; font-size: 11.5px; color: #c0213a; background: #ffe2e5;
            border-radius: 6px; padding: 2px 8px; }
        .lol-late { display: inline-flex; align-items: center; justify-content: center; min-width: 34px; height: 30px;
            border-radius: 8px; font-weight: 700; background: #f1f1f4; color: #5e6278; }
        .lol-late.on { background: #fff4de; color: #b97600; }
        .lol-in { width: 76px; text-align: center; }
        .lol-in-wrap { min-width: 84px; text-align: center; }
        .lol-hint { font-size: 11px; color: #a1a5b7; margin-top: 3px; white-space: nowrap; }
        .lol-money { font-weight: 700; color: #e0334c; }
        .lol-group-salary { background: #fff8f8; }
        .lol-empty { text-align: center; padding: 40px 0; color: #a1a5b7; }
        .dataTables_filter { float: right; }
    </style>

    {{-- ===== Page title ===== --}}
    <div id="kt_app_toolbar" class="app-toolbar py-3 py-lg-6">
        <div id="kt_app_toolbar_container" class="app-container d-flex flex-stack">
            <div class="page-title d-flex flex-column justify-content-center flex-wrap me-3">
                <h3 class="mb-0">Late & Leave Deduction</h3>
                <div class="lol-subtitle">
                    Review monthly employee late attendance and approve leave or salary deductions.
                </div>
            </div>
        </div>
    </div>

    <div id="kt_app_content" class="app-content flex-column-fluid">
        <div id="kt_app_content_container" class="app-container">

            {{-- ===== 1. Current rule ===== --}}
            <div class="card card-flush mb-5">
                <div class="card-body py-4">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                        <div class="lol-rule">
                            <span class="lol-rule-label">Current Policy:</span>

                            <span class="lol-pill primary">
                                {{ $policy->late_count }} late arrivals = {{ $policy->deduct_days }} deduction day(s)
                                {{ $policy->leave_type == 'Salary' ? 'Salary Deduction' : $policy->leave_type . ' Leave' }}
                            </span>

                            @if ($policy->fallback_leave_type)
                                <span class="lol-pill {{ $policy->fallback_leave_type == 'Salary' ? 'salary' : '' }}">
                                    If Leave Balance Is Insufficient:
                                    {{ $policy->fallback_leave_type == 'Salary' ? 'Salary Deduction' : $policy->fallback_leave_type . ' Leave' }}
                                </span>
                            @endif

                            <span class="lol-pill">
                                {{ $policy->repeat_deduction ? 'Repeated Deduction (6 Late = 2x)' : 'One-Time Deduction' }}
                            </span>

                            @if ($policy->count_early_out)
                                <span class="lol-pill">Early Departure Counts as Late</span>
                            @endif
                        </div>

                        <button class="btn btn-sm btn-light-primary" type="button"
                            data-bs-toggle="collapse" data-bs-target="#late_policy_form">
                            Change Policy
                        </button>
                    </div>

                    <div id="late_policy_form" class="collapse">
                        <hr class="my-4">

                        <form method="POST" action="{{ route('late_leave_policy_save') }}">
                            @csrf

                            <div class="row g-4">

                                <div class="col-md-3 col-sm-6">
                                    <label class="form-label fs-7 fw-semibold">Required Late Arrivals</label>
                                    <input type="number" min="1" max="31" name="late_count"
                                        class="form-control form-control-sm" value="{{ $policy->late_count }}" required>
                                    <div class="lol-hint">Number of late arrivals required for deduction.</div>
                                </div>

                                <div class="col-md-3 col-sm-6">
                                    <label class="form-label fs-7 fw-semibold">Deduction Days</label>
                                    <input type="number" min="1" max="31" name="deduct_days"
                                        class="form-control form-control-sm" value="{{ $policy->deduct_days }}" required>
                                    <div class="lol-hint">Number of leave or salary deduction days.</div>
                                </div>

                                <div class="col-md-3 col-sm-6">
                                    <label class="form-label fs-7 fw-semibold">Deduction Type</label>
                                    <select name="leave_type" class="form-select form-select-sm">
                                        @foreach (\App\Models\LateLeavePolicy::POLICY_TYPES as $t)
                                            <option value="{{ $t }}" {{ $policy->leave_type == $t ? 'selected' : '' }}>
                                                {{ $t == 'Salary' ? 'Salary Deduction' : $t . ' Leave' }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="col-md-3 col-sm-6">
                                    <label class="form-label fs-7 fw-semibold">Alternative Deduction Type</label>
                                    <select name="fallback_leave_type" class="form-select form-select-sm">
                                        <option value="">None</option>
                                        @foreach (\App\Models\LateLeavePolicy::POLICY_TYPES as $t)
                                            <option value="{{ $t }}" {{ $policy->fallback_leave_type == $t ? 'selected' : '' }}>
                                                {{ $t == 'Salary' ? 'Salary Deduction' : $t . ' Leave' }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="col-md-4 col-sm-6">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" name="repeat_deduction"
                                            value="1" id="repeat_deduction"
                                            {{ $policy->repeat_deduction ? 'checked' : '' }}>
                                        <label class="form-check-label fs-7" for="repeat_deduction">
                                            Enable Repeated Deduction (6 Late = 2x)
                                        </label>
                                    </div>
                                </div>

                                <div class="col-md-4 col-sm-6">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" name="count_early_out"
                                            value="1" id="count_early_out"
                                            {{ $policy->count_early_out ? 'checked' : '' }}>
                                        <label class="form-check-label fs-7" for="count_early_out">
                                            Count Early Departure as Late
                                        </label>
                                    </div>
                                </div>

                                <div class="col-md-4 text-md-end">
                                    <button type="submit" class="btn btn-sm btn-primary px-6">
                                        Save Policy
                                    </button>
                                </div>

                            </div>
                        </form>
                    </div>
                </div>
            </div>

            {{-- ===== 2. Filter + summary ===== --}}
            <div class="card card-flush mb-5">
                <div class="card-body py-5">

                    <div class="lol-filter mb-5">

                        <div class="lol-field">
                            <label for="year">Year</label>
                            <select class="form-select form-select-sm" data-control="select2" id="year" name="year">
                                @for ($year = '2023'; $year <= date('Y') + 7; $year++)
                                    <option value="{{ $year }}" {{ date('Y') == $year ? 'selected' : '' }}>
                                        {{ $year }}
                                    </option>
                                @endfor
                            </select>
                        </div>

                        <div class="lol-field">
                            <label for="month">Month</label>
                            <select class="form-select form-select-sm" data-control="select2" id="month" name="month">
                                <option value="">Select Month</option>
                                @foreach (['january', 'february', 'march', 'april', 'may', 'june', 'july', 'august', 'september', 'october', 'november', 'december'] as $m)
                                    <option value="{{ $m }}" {{ strtolower(date('F')) == $m ? 'selected' : '' }}>
                                        {{ ucfirst($m) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <button type="button" id="searchBtn" class="btn btn-sm btn-primary px-6">
                                Search
                            </button>
                        </div>

                    </div>

                    <div class="lol-stats">

                        <div class="lol-stat">
                            <div class="n" id="st_total">0</div>
                            <div class="t">Total Employees</div>
                        </div>

                        <div class="lol-stat warn">
                            <div class="n" id="st_late">0</div>
                            <div class="t">Employees with Late Arrivals</div>
                        </div>

                        <div class="lol-stat due">
                            <div class="n" id="st_due">0</div>
                            <div class="t">Pending Approvals</div>
                        </div>

                        <div class="lol-stat ok">
                            <div class="n" id="st_done">0</div>
                            <div class="t">Approved</div>
                        </div>

                    </div>
                </div>
            </div>

            {{-- ===== 3. Table ===== --}}
            <div class="card card-flush">
                <div id="tableDiv" class="card-body">

                    <div id="messageContainer" class="alert mb-5" style="display: none;"></div>

                    <form id="myForm" onsubmit="return false;">

                        <div class="lol-toolbar mb-5">

                            <div class="left">
                                <button type="button" class="btn btn-sm btn-success px-5"
                                    onclick="submitSelectedRows()">
                                    Approve Selected
                                    <span class="badge badge-white ms-2" id="selCount">0</span>
                                </button>

                                <button type="button" class="btn btn-sm btn-light-primary" id="selectDueBtn">
                                    Select All Pending
                                </button>
                            </div>

                            <div class="right">
                                <div class="form-check form-switch form-check-custom form-check-solid">
                                    <input class="form-check-input" type="checkbox" id="onlyLate">
                                    <label class="form-check-label fs-7" for="onlyLate">
                                        Show Only Employees with Late Arrivals
                                    </label>
                                </div>
                            </div>

                        </div>

                        <div class="table-responsive">

                            <table class="table table-row-dashed align-middle fs-7 gy-4 mb-0" id="late_of_leave">

                                <thead>
                                    <tr class="text-start text-uppercase gs-0">
                                        <th class="w-40px">
                                            <input type="checkbox" id="select-all-checkbox">
                                        </th>
                                        <th class="min-w-200px">Employee</th>
                                        <th class="min-w-110px">Status</th>
                                        <th class="text-center">Late Arrivals</th>
                                        <th class="text-center">Leave Deduction<small>Days</small></th>
                                        <th class="text-center">Casual<small>Leave</small></th>
                                        <th class="text-center">Sick<small>Leave</small></th>
                                        <th class="text-center">Annual<small>Leave</small></th>
                                        <th class="text-center">Special<small>Leave</small></th>
                                        <th class="text-center lol-group-salary">Salary<small>Days</small></th>
                                        <th class="text-center lol-group-salary">Salary Deduction<small>Amount (Tk)</small></th>
                                    </tr>
                                </thead>

                                <tbody class="fw-semibold text-gray-700" id="attendance_list">
                                    <!-- Rows are dynamically generated using JavaScript -->
                                </tbody>

                            </table>

                        </div>
                    </form>
                </div>
            </div>

        </div>
    </div>

</x-default-layout>

<meta name="csrf-token" content="{{ csrf_token() }}">

<script>

    var table = $('#late_of_leave').DataTable({
        pageLength: 100,
        order: [],
        columnDefs: [{ orderable: false, targets: [0, 5, 6, 7, 8, 9, 10] }],
        language: {
            emptyTable: '<div class="lol-empty">No employees found.</div>'
        }
    });

    // ---------- Helpers ----------

    function deductionSource(d) {
        if (d.status === 'pending') {
            let src = {};
            (d.deductions || []).forEach(x => {
                src[x.type] = x.days;
            });
            return src;
        }
        return d.approved || {};
    }

    // Leave type input and remaining balance
    function dedInput(d, type) {
        let days = deductionSource(d)[type] || 0;

        if (type === 'Salary') {
            return '<div class="lol-in-wrap">'
                 + '<input type="number" min="0" max="31" class="form-control form-control-sm lol-in ded-input mx-auto" data-type="Salary" value="' + days + '">'
                 + '<div class="lol-hint">Salary deduction days</div></div>';
        }

        let before = (d.balances && d.balances[type] !== undefined) ? d.balances[type] : 0;

        return '<div class="lol-in-wrap">'
             + '<input type="number" min="0" max="' + before + '" class="form-control form-control-sm lol-in ded-input mx-auto" data-type="' + type + '" data-before="' + before + '" value="' + days + '">'
             + '<div class="lol-hint">Remaining Balance: <span class="bal-left">' + (before - days) + '</span></div></div>';
    }

    // Calculate salary deduction amount
    function salaryAmount(d) {
        let days = deductionSource(d)['Salary'] || 0;
        let perDay = parseFloat(d.per_day_salary) || 0;

        return '<div class="text-center">'
             + '<span class="lol-money salary-amt" data-perday="' + perDay + '">' + (days * perDay).toFixed(2) + '</span>'
             + '<div class="lol-hint">Daily Salary: ' + perDay.toFixed(2) + '</div></div>';
    }

    function statusBadge(d) {
        if (d.status === 'approved') {
            return '<span class="badge badge-light-success">Approved</span>';
        }

        if (d.status === 'changed') {
            return '<span class="badge badge-light-warning">Late Count Changed</span>'
                 + '<div class="lol-hint">Re-approval Required</div>';
        }

        return '<span class="badge badge-light-primary">Pending</span>';
    }

    function showMessage(isSuccess, text) {
        $('#messageContainer')
            .removeClass('alert-success alert-danger')
            .addClass(isSuccess ? 'alert-success' : 'alert-danger')
            .html(text)
            .show();

        setTimeout(function () {
            $('#messageContainer').hide();
        }, 5000);
    }

    function updateSelCount() {
        $('#selCount').text($(table.rows().nodes()).find('.row-checkbox:checked').length);
    }

    // ---------- Input validation ----------

    $(document).on('input', '.ded-input', function () {

        let type = $(this).data('type');
        let v = parseInt($(this).val()) || 0;

        if (type === 'Salary') {

            if (v < 0) {
                v = 0;
                $(this).val(0);
            }

            if (v > 31) {
                v = 31;
                $(this).val(31);
            }

            let amt = $(this).closest('tr').find('.salary-amt');

            amt.text((v * (parseFloat(amt.data('perday')) || 0)).toFixed(2));

            return;
        }

        // Leave deduction cannot exceed available balance
        let before = parseFloat($(this).data('before')) || 0;

        if (v > before) {
            v = before;
            $(this).val(v);
        }

        if (v < 0) {
            v = 0;
            $(this).val(v);
        }

        $(this).closest('.lol-in-wrap').find('.bal-left').text(before - v);

    });

    // ---------- Selection ----------

    $('#select-all-checkbox').on('click', function () {

        // Select only currently visible/filtered rows
        $(table.rows({ search: 'applied' }).nodes())
            .find('.row-checkbox')
            .prop('checked', this.checked);

        updateSelCount();
    });

    $(document).on('change', '.row-checkbox', updateSelCount);

    $('#selectDueBtn').on('click', function () {

        $(table.rows().nodes()).find('.row-checkbox').prop('checked', false);

        $(table.rows({ search: 'applied' }).nodes())
            .filter('[data-due="1"]')
            .find('.row-checkbox')
            .prop('checked', true);

        updateSelCount();
    });

    // Show only employees with late arrivals
    $.fn.dataTable.ext.search.push(function (settings, data, dataIndex) {

        if (settings.nTable.id !== 'late_of_leave' || !$('#onlyLate').is(':checked')) {
            return true;
        }

        return parseInt($(table.row(dataIndex).node()).attr('data-late')) > 0;
    });

    $('#onlyLate').on('change', function () {
        table.draw();
    });

    // ---------- Load data ----------

    function renderStats(data) {

        let late = 0, due = 0, done = 0;

        data.forEach(d => {

            if (parseInt(d.Late_Count) > 0) {
                late++;
            }

            let needs = (parseInt(d.late_leave) || 0) + (parseInt(d.salary_days) || 0) > 0;

            if (d.status === 'approved') {
                done++;
            } else if (needs || d.status === 'changed') {
                due++;
            }

        });

        $('#st_total').text(data.length);
        $('#st_late').text(late);
        $('#st_due').text(due);
        $('#st_done').text(done);
    }

    function CallBack(pdfdata) {

        let url;

        var year = $('#year').val();
        var month = $('#month').val();

        url = '{{ route('late_of_leave_report_search', ['year' => ':year', 'month' => ':month', 'pdf' => ':pdf']) }}';

        url = url.replace(':year', year);
        url = url.replace(':month', month);
        url = url.replace(':pdf', pdfdata);

        if (pdfdata == 'list') {

            $.ajax({

                url: url,
                type: "GET",
                data: { "_token": "{{ csrf_token() }}" },
                dataType: "json",

                success: function (data) {

                    table.clear();

                    $('#select-all-checkbox').prop('checked', false);

                    data.forEach(function (d) {

                        let lateCount = parseInt(d.Late_Count) || 0;

                        let needs = (parseInt(d.late_leave) || 0) + (parseInt(d.salary_days) || 0) > 0
                                    || d.status === 'changed';

                        let due = (d.status !== 'approved' && needs) ? 1 : 0;

                        let nameHtml = '<div class="lol-emp"><div class="name">' + d.employee_name + '</div>'
                                     + '<div class="code">Employee Code: ' + d.employee_code + '</div>';

                        if (d.uncovered_days > 0) {
                            nameHtml += '<span class="lol-warn">' + d.uncovered_days + ' day(s) could not be covered due to insufficient leave balance.</span>';
                        }

                        nameHtml += '</div>';

                        // Hidden inputs required for submission
                        let lateCell = '<div class="text-center"><span class="lol-late ' + (lateCount > 0 ? 'on' : '') + '">' + lateCount + '</span>'
                                     + '<input type="hidden" name="late_count[]" value="' + lateCount + '"></div>';

                        let leaveCell = '<div class="text-center">' + (d.late_leave || 0)
                                     + '<input type="hidden" name="late_leave[]" value="' + (d.late_leave || 0) + '"></div>';

                        let node = table.row.add([

                            '<input type="checkbox" class="row-checkbox" name="selected_users[]" value="' + d.eid + '">',

                            nameHtml,

                            statusBadge(d),

                            lateCell,

                            leaveCell,

                            dedInput(d, 'Casual'),

                            dedInput(d, 'Sick'),

                            dedInput(d, 'Annual'),

                            dedInput(d, 'Special'),

                            dedInput(d, 'Salary'),

                            salaryAmount(d)

                        ]).node();

                        $(node)
                            .attr('data-late', lateCount)
                            .attr('data-due', due)
                            .addClass(lateCount > 0 ? 'lol-has-late' : 'lol-no-late');

                        $(node).find('td:nth-last-child(-n+2)').addClass('lol-group-salary');

                    });

                    table.draw();

                    renderStats(data);

                    updateSelCount();

                }

            });

        }

    }

    CallBack("list");

    $('#searchBtn').on('click', function () {
        CallBack("list");
    });

    // ---------- Approve selected employees ----------

    function submitSelectedRows() {

        let selectedRows = $(table.rows().nodes()).find('.row-checkbox:checked');

        if (selectedRows.length === 0) {
            alert('Please select at least one employee.');
            return;
        }

        let selectedData = [];

        selectedRows.each(function () {

            let row = $(this).closest('tr');

            selectedData.push({

                'selected_users': row.find('[name="selected_users[]"]').val(),

                'late_count': row.find('[name="late_count[]"]').val(),

                'late_leave': row.find('[name="late_leave[]"]').val(),

                'deductions': JSON.stringify(
                    row.find('.ded-input').map(function () {
                        return {
                            type: $(this).data('type'),
                            days: parseInt($(this).val()) || 0
                        };
                    }).get().filter(x => x.days > 0)
                ),

                'month': $('#month').val(),

                'year': $('#year').val(),

            });

        });

        $.ajax({

            url: '{{ route("late_of_leave_add") }}',

            method: 'POST',

            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
            },

            data: {
                selectedData: selectedData
            },

            success: function () {

                showMessage(true, 'Late attendance deductions have been saved successfully.');

                CallBack("list");

            },

            error: function (error) {

                let msg = (error.responseJSON && error.responseJSON.error)
                    ? error.responseJSON.error
                    : 'Something went wrong. Please try again.';

                showMessage(false, msg);

            }

        });

    }

</script>
```