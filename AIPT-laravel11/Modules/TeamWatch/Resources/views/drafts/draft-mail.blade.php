<!DOCTYPE html>
<html xmlns:v="urn:schemas-microsoft-com:vml" xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:w="urn:schemas-microsoft-com:office:word" xmlns:m="http://schemas.microsoft.com/office/2004/12/omml" xmlns="http://www.w3.org/TR/REC-html40">
<head>
<meta http-equiv=Content-Type content="text/html; charset=unicode">
<meta name=ProgId content=Word.Document>
<meta name=Generator content="Microsoft Word 15">
<meta name=Originator content="Microsoft Word 15">
<title>Draft #{{ $draft->id }} - {{ $draft->Applicant ?? 'Trademark Draft' }}</title>
<style>
body { font-family: 'Times New Roman', serif; margin: 0; padding: 20px; background: #f5f5f5; }
.email-container { max-width: 800px; margin: 0 auto; background: white; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); overflow: hidden; }
.email-header { background: #2c3e50; color: white; padding: 20px; text-align: center; }
.email-header h1 { margin: 0; font-size: 1.8em; }
.email-header p { margin: 5px 0 0 0; opacity: 0.9; }
.email-body { padding: 30px; }
.draft-info { background: #f8f9fa; padding: 20px; border-radius: 6px; margin: 20px 0; border-left: 4px solid #3498db; }
.info-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 15px; margin: 20px 0; }
.info-item { background: white; padding: 15px; border-radius: 4px; border: 1px solid #e9ecef; }
.info-label { font-weight: bold; color: #2c3e50; margin-bottom: 5px; }
.info-value { color: #555; }
.status-badge { display: inline-block; padding: 6px 12px; border-radius: 20px; font-size: 0.85em; font-weight: bold; text-transform: uppercase; }
.status-created { background: #e3f2fd; color: #1976d2; }
.status-assigned { background: #fff3e0; color: #f57c00; }
.status-rejected { background: #ffebee; color: #d32f2f; }
.status-sent-to-client { background: #f3e5f5; color: #7b1fa2; }
.status-client-responded { background: #e8f5e8; color: #388e3c; }
.status-sent-to-litigation { background: #fff8e1; color: #fbc02d; }
.history-section { margin: 30px 0; }
.history-item { background: #f8f9fa; padding: 15px; margin: 10px 0; border-radius: 4px; border-left: 3px solid #6c757d; }
.history-type { font-weight: bold; color: #2c3e50; }
.history-comment { margin: 5px 0; color: #555; }
.history-meta { font-size: 0.85em; color: #6c757d; }
.actions { text-align: center; padding: 20px; background: #f8f9fa; border-top: 1px solid #e9ecef; }
.btn { display: inline-block; padding: 10px 20px; margin: 5px; background: #3498db; color: white; text-decoration: none; border-radius: 4px; font-weight: bold; }
.btn:hover { background: #2980b9; }
.btn-success { background: #27ae60; }
.btn-success:hover { background: #229954; }
.btn-warning { background: #f39c12; }
.btn-warning:hover { background: #e67e22; }
@media print { .actions { display: none; } .btn { display: none; } }
</style>
</head>
<body>
<div class="email-container">
    <!-- Email Header -->
    <div class="email-header">
        <h1>Draft #{{ $draft->id }}</h1>
        <p>{{ $draft->Applicant ?? 'Trademark Draft' }} - {{ $draft->country_name ?? 'Unknown Country' }}</p>
    </div>

    <!-- Email Body -->
    <div class="email-body">
        <!-- Draft Information -->
        <div class="draft-info">
            <h2 style="margin-top: 0; color: #2c3e50;">Draft Information</h2>
            <div class="info-grid">
                <div class="info-item">
                    <div class="info-label">Draft ID</div>
                    <div class="info-value">#{{ $draft->id }}</div>
                </div>
                <div class="info-item">
                    <div class="info-label">Applicant</div>
                    <div class="info-value">{{ $draft->Applicant ?? 'N/A' }}</div>
                </div>
                <div class="info-item">
                    <div class="info-label">Country</div>
                    <div class="info-value">{{ $draft->country_name ?? 'N/A' }}</div>
                </div>
                <div class="info-item">
                    <div class="info-label">Client</div>
                    <div class="info-value">{{ $draft->related_TKT ? 'TKT #' . $draft->related_TKT : 'N/A' }}</div>
                </div>
                <div class="info-item">
                    <div class="info-label">Applicant</div>
                    <div class="info-value">{{ $draft->applicant_name ?? 'N/A' }}</div>
                </div>
                <div class="info-item">
                    <div class="info-label">Status</div>
                    <div class="info-value">
                        <span class="status-badge status-{{ str_replace(' ', '-', strtolower($draft->status ?? 'created')) }}">
                            {{ $draft->status ?? 'Created' }}
                        </span>
                    </div>
                </div>
                <div class="info-item">
                    <div class="info-label">Assigned To</div>
                    <div class="info-value">{{ $draft->assigned_user_name ?? 'Unassigned' }}</div>
                </div>
                <div class="info-item">
                    <div class="info-label">Class</div>
                    <div class="info-value">
                        <span class="badge badge-secondary">{{ $draft->class ?? 'N/A' }}</span>
                    </div>
                </div>
                <div class="info-item">
                    <div class="info-label">Created Date</div>
                    <div class="info-value">{{ $draft->created_at ? \Carbon\Carbon::parse($draft->created_at)->format('M j, Y \a\t g:i A') : 'N/A' }}</div>
                </div>
            </div>
        </div>

        <!-- Additional Details -->
        @if($draft->filing_no || $draft->filing_date || $draft->publication_date)
        <div class="draft-info">
            <h3 style="color: #2c3e50;">Filing Information</h3>
            @if($draft->filing_no)
            <div class="info-item">
                <div class="info-label">Filing Number</div>
                <div class="info-value">{{ $draft->filing_no }}</div>
            </div>
            @endif
            @if($draft->filing_date)
            <div class="info-item">
                <div class="info-label">Filing Date</div>
                <div class="info-value">{{ \Carbon\Carbon::parse($draft->filing_date)->format('M j, Y') }}</div>
            </div>
            @endif
            @if($draft->publication_date)
            <div class="info-item">
                <div class="info-label">Publication Date</div>
                <div class="info-value">{{ \Carbon\Carbon::parse($draft->publication_date)->format('M j, Y') }}</div>
            </div>
            @endif
        </div>
        @endif

        <!-- Draft History -->
        @if($history->count() > 0)
        <div class="history-section">
            <h2 style="color: #2c3e50;">Draft History</h2>
            @foreach($history as $item)
            <div class="history-item">
                <div class="history-type">{{ $item->type ?? 'Update' }}</div>
                <div class="history-comment">{{ $item->comment ?? 'No comment' }}</div>
                <div class="history-meta">
                    Added by: {{ $item->added_by_name ?? 'Unknown' }} | 
                    Date: {{ \Carbon\Carbon::parse($item->created_at)->format('M j, Y \a\t g:i A') }}
                    @if($item->file_path)
                        | <a href="{{ asset('TMW_Draft_files/' . $item->file_path) }}" target="_blank">View Attachment</a>
                    @endif
                </div>
            </div>
            @endforeach
        </div>
        @endif

        <!-- Email Content -->
        <div style="margin: 30px 0; padding: 20px; background: #f8f9fa; border-radius: 6px;">
            <h3 style="color: #2c3e50; margin-top: 0;">Email Content</h3>
            <p><strong>Subject:</strong> Draft #{{ $draft->id }} - {{ $draft->Applicant ?? 'Trademark Draft' }} Status Update</p>
            <p><strong>To:</strong> Client (TKT #{{ $draft->related_TKT ?? 'N/A' }})</p>
            <p><strong>From:</strong> TeamWatch System (teamwatch@aiptlaw.com)</p>
            
            <div style="margin: 20px 0; padding: 15px; background: white; border-radius: 4px; border-left: 4px solid #3498db;">
                <p>Dear Valued Client,</p>
                <p>We hope this email finds you well. We are writing to provide you with an update on your trademark draft #{{ $draft->id }}.</p>
                
                <p><strong>Current Status:</strong> {{ $draft->status ?? 'Created' }}</p>
                <p><strong>Applicant:</strong> {{ $draft->Applicant ?? 'N/A' }}</p>
                <p><strong>Country:</strong> {{ $draft->country_name ?? 'N/A' }}</p>
                
                @if($draft->status === 'client responded')
                    <p>Thank you for your response. We have received your feedback and will proceed accordingly.</p>
                @elseif($draft->status === 'rejected')
                    <p>We regret to inform you that this draft has been rejected. Please contact us for more information.</p>
                @elseif($draft->status === 'sent to litigation')
                    <p>This draft has been forwarded to our litigation department for further processing.</p>
                @else
                    <p>This draft is currently being processed by our team. We will keep you updated on any developments.</p>
                @endif
                
                <p>If you have any questions or require additional information, please do not hesitate to contact us.</p>
                
                <p>Best regards,<br>
                TeamWatch Team<br>
                AIPT Law Firm</p>
            </div>
        </div>
    </div>

    <!-- Actions -->
    <div class="actions">
        <a href="{{ route('tmw.drafts.edit', $draft->id) }}" class="btn btn-warning">Edit Draft</a>
        <a href="{{ route('tmw.drafts.index') }}" class="btn">Back to Drafts</a>
        <button onclick="window.print()" class="btn btn-success">Print Email</button>
        <button onclick="downloadAsOFT()" class="btn btn-info">📧 Download as .OFT</button>
    </div>
</div>

<script>
function copyEmailContent() {
    const emailContent = document.querySelector('.email-container').innerHTML;
    navigator.clipboard.writeText(emailContent).then(function() {
        alert('Email content copied to clipboard!');
    });
}

function downloadAsOFT() {
    // Get the HTML content
    const htmlContent = document.documentElement.outerHTML;
    
    // Create OFT content (Outlook Template format)
    const oftContent = `MIME-Version: 1.0
Content-Type: multipart/alternative; boundary="boundary123"

--boundary123
Content-Type: text/plain; charset="utf-8"
Content-Transfer-Encoding: 7bit

Draft #{{ $draft->id }} - {{ $draft->Applicant ?? 'Trademark Draft' }}

Dear Valued Client,

We hope this email finds you well. We are writing to provide you with an update on your trademark draft #{{ $draft->id }}.

Current Status: {{ $draft->status ?? 'Created' }}
Applicant: {{ $draft->Applicant ?? 'N/A' }}
Country: {{ $draft->country_name ?? 'N/A' }}

Please review the attached information and let us know if you have any questions.

Best regards,
TeamWatch System
AIPT Law Firm

--boundary123
Content-Type: text/html; charset="utf-8"
Content-Transfer-Encoding: 7bit

${htmlContent}

--boundary123--`;

    // Create and download file
    const blob = new Blob([oftContent], { type: 'application/vnd.ms-outlook' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'draft-{{ $draft->id }}-{{ date('Y-m-d') }}.oft';
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    window.URL.revokeObjectURL(url);
}
</script>
</body>
</html>
