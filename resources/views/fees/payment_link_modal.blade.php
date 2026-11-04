<!-- Generate Payment Link Modal -->
<div class="modal fade" id="generatePaymentLinkModal" tabindex="-1" role="dialog" aria-labelledby="generatePaymentLinkLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title font-weight-bold" id="generatePaymentLinkLabel">
                    <i class="fa fa-link text-primary mr-1"></i> {{ __('Generate Fee Payment Link') }}
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="link_modal_student_id">
                <input type="hidden" id="link_modal_fees_id">

                <div class="form-group mb-2">
                    <label class="text-muted small font-weight-bold mb-1">{{ __('Student Name') }}</label>
                    <div id="link_modal_student_name" class="font-weight-bold text-dark h6 mb-0">-</div>
                </div>

                <div class="form-group mb-3">
                    <label class="text-muted small font-weight-bold mb-1">{{ __('Pending Fees') }}</label>
                    <div class="text-danger font-weight-bold h5 mb-0">₹ <span id="link_modal_remaining_display">0.00</span></div>
                </div>

                <div class="form-group">
                    <label for="link_modal_amount" class="font-weight-bold">{{ __('Amount to Collect') }} <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <div class="input-group-prepend">
                            <span class="input-group-text font-weight-bold">₹</span>
                        </div>
                        <input type="number" class="form-control" id="link_modal_amount" min="1" step="any" placeholder="{{ __('Enter amount') }}">
                    </div>
                    <small class="form-text text-muted">{{ __('You can generate a link for full pending fees or a custom partial/installment amount.') }}</small>
                </div>

                <div id="link_modal_error_alert" class="alert alert-danger py-2" style="display: none;"></div>

                <div class="text-center my-3">
                    <button type="button" id="btn_modal_generate_link" class="btn btn-gradient-primary btn-block py-2 font-weight-bold">
                        <i class="fa fa-bolt mr-1"></i> {{ __('Generate Payment Link') }}
                    </button>
                </div>

                <!-- Result Box -->
                <div id="link_modal_result_box" class="mt-4 p-3 border rounded bg-light" style="display: none;">
                    <div class="text-success font-weight-bold small mb-2">
                        <i class="fa fa-check-circle mr-1"></i> {{ __('Payment Link Ready!') }}
                    </div>
                    <div class="input-group mb-3">
                        <input type="text" id="link_modal_generated_url" class="form-control bg-white" readonly>
                        <div class="input-group-append">
                            <button class="btn btn-outline-primary" id="btn_modal_copy_link" type="button">
                                <i class="fa fa-copy"></i> {{ __('Copy') }}
                            </button>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center">
                        <a id="btn_modal_whatsapp_share" href="#" target="_blank" class="btn btn-success flex-fill mr-2">
                            <i class="fa fa-whatsapp mr-1"></i> {{ __('Send on WhatsApp') }}
                        </a>
                        <a id="btn_modal_open_page" href="#" target="_blank" class="btn btn-outline-secondary">
                            <i class="fa fa-external-link"></i> {{ __('Open') }}
                        </a>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">{{ __('Close') }}</button>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function () {
    // Open modal on click of any .generate-payment-link-btn
    $(document).on('click', '.generate-payment-link-btn', function (e) {
        e.preventDefault();
        const $btn = $(this);
        const studentId = $btn.attr('data-student-id') || $btn.data('student-id');
        const studentName = $btn.attr('data-student-name') || $btn.data('student-name');
        const feeId = $btn.attr('data-fee-id') || $btn.data('fee-id') || $btn.attr('data-fees-id') || $btn.data('fees-id') || '';
        const remaining = parseFloat($btn.attr('data-remaining') || $btn.data('remaining')) || 0;

        $('#link_modal_student_id').val(studentId);
        $('#link_modal_fees_id').val(feeId);
        $('#link_modal_student_name').text(studentName);
        $('#link_modal_remaining_display').text(remaining.toFixed(2));
        $('#link_modal_amount').val(remaining > 0 ? remaining : '');
        $('#link_modal_amount').attr('max', remaining > 0 ? remaining : '');

        $('#link_modal_error_alert').hide().text('');
        $('#link_modal_result_box').hide();
        $('#btn_modal_generate_link').prop('disabled', false).html('<i class="fa fa-bolt mr-1"></i> {{ __("Generate Payment Link") }}');

        $('#generatePaymentLinkModal').modal('show');
    });

    // Generate link click
    $('#btn_modal_generate_link').on('click', function () {
        const studentId = $('#link_modal_student_id').val();
        const feeId = $('#link_modal_fees_id').val();
        const amount = parseFloat($('#link_modal_amount').val());
        const maxAmount = parseFloat($('#link_modal_amount').attr('max')) || 0;

        $('#link_modal_error_alert').hide().text('');

        if (!amount || amount <= 0) {
            $('#link_modal_error_alert').text('Please enter a valid amount greater than 0.').slideDown();
            return;
        }

        if (maxAmount > 0 && amount > maxAmount) {
            $('#link_modal_error_alert').text('Amount cannot exceed pending fees of ₹' + maxAmount.toFixed(2)).slideDown();
            return;
        }

        const btn = $(this);
        btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin mr-1"></i> Generating...');

        $.ajax({
            url: "{{ route('fees.generate.payment.link') }}",
            type: "POST",
            data: {
                _token: $('meta[name="csrf-token"]').attr('content'),
                student_id: studentId,
                fees_id: feeId,
                amount: amount
            },
            success: function (res) {
                btn.prop('disabled', false).html('<i class="fa fa-bolt mr-1"></i> {{ __("Generate Payment Link") }}');
                if (res.error) {
                    $('#link_modal_error_alert').text(res.message).slideDown();
                    return;
                }

                $('#link_modal_generated_url').val(res.url);
                $('#btn_modal_whatsapp_share').attr('href', res.whatsapp_url);
                $('#btn_modal_open_page').attr('href', res.url);
                $('#link_modal_result_box').slideDown();
            },
            error: function (xhr) {
                btn.prop('disabled', false).html('<i class="fa fa-bolt mr-1"></i> {{ __("Generate Payment Link") }}');
                let msg = 'Failed to generate payment link. Please try again.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    msg = xhr.responseJSON.message;
                }
                $('#link_modal_error_alert').text(msg).slideDown();
            }
        });
    });

    // Copy to clipboard
    $('#btn_modal_copy_link').on('click', function () {
        const urlInput = document.getElementById('link_modal_generated_url');
        urlInput.select();
        urlInput.setSelectionRange(0, 99999);
        navigator.clipboard.writeText(urlInput.value).then(function () {
            const copyBtn = $('#btn_modal_copy_link');
            const origHtml = copyBtn.html();
            copyBtn.html('<i class="fa fa-check text-success"></i> Copied!');
            setTimeout(function () {
                copyBtn.html(origHtml);
            }, 2000);
        }).catch(function () {
            document.execCommand('copy');
            alert('Link copied to clipboard!');
        });
    });
});
</script>

