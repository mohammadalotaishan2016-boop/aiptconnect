@php
    $mime = $attachment['mime_type'] ?? '';
    $ext = strtolower(pathinfo($attachment['original_name'] ?? '', PATHINFO_EXTENSION));
    $isAudio = str_starts_with((string) $mime, 'audio/')
        || in_array($ext, ['mp3', 'm4a', 'wav', 'aac', 'ogg', 'opus', 'webm', 'flac', 'wma'], true);
    $isImage = str_starts_with((string) $mime, 'image/')
        || in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp'], true);
    $isExcel = in_array($ext, ['xls', 'xlsx'], true)
        || in_array($mime, [
            'application/vnd.ms-excel',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ], true);
    $isPdf = $ext === 'pdf' || $mime === 'application/pdf';
    /** @var string|null $downloadUrl Route URL that streams the file (production-safe). Falls back to /storage URL. */
    $url = $downloadUrl ?? \Illuminate\Support\Facades\Storage::url($attachment['path']);
    /** @var string|null $deleteUrl URL that deletes this attachment (optional). */
    $deleteUrl = $deleteUrl ?? null;
    $sizeKb = isset($attachment['size']) ? number_format($attachment['size'] / 1024, 1) : null;
@endphp
<div class="attachment-item mb-3 {{ $isAudio ? 'attachment-item-audio border rounded p-2 bg-light' : '' }}">
    @if($isAudio)
        <div class="d-flex align-items-center flex-wrap mb-1">
            <i class="fas fa-microphone text-primary mr-2" title="{{ __('Voice / audio') }}"></i>
            <strong class="mr-2">{{ $attachment['original_name'] }}</strong>
            @if($sizeKb !== null)
                <small class="text-muted">({{ $sizeKb }} KB)</small>
            @endif
            <a href="{{ $url }}" class="btn btn-link btn-sm py-0 ml-auto" download target="_blank">{{ __('Download') }}</a>
            @if($deleteUrl)
                <button type="button"
                        class="btn btn-link btn-sm text-danger py-0 ml-2 js-secretary-delete-attachment"
                        data-delete-url="{{ $deleteUrl }}"
                        data-filename="{{ $attachment['original_name'] ?? '' }}">
                    {{ __('Delete') }}
                </button>
            @endif
        </div>
        <audio controls class="w-100" style="max-width: 100%; height: 36px;" preload="metadata">
            <source src="{{ $url }}" @if($mime) type="{{ $mime }}" @endif>
            {{ __('Your browser does not support audio. Use the download link.') }}
        </audio>
    @elseif($isImage)
        <div class="border rounded p-2 bg-light">
            <div class="d-flex align-items-center flex-wrap mb-2">
                <i class="fas fa-image text-primary mr-2"></i>
                <a href="{{ $url }}" target="_blank" class="mr-2">{{ $attachment['original_name'] ?? __('Image') }}</a>
                @if($sizeKb !== null)
                    <small class="text-muted">({{ $sizeKb }} KB)</small>
                @endif
                @if($deleteUrl)
                    <button type="button"
                            class="btn btn-link btn-sm text-danger py-0 ml-auto js-secretary-delete-attachment"
                            data-delete-url="{{ $deleteUrl }}"
                            data-filename="{{ $attachment['original_name'] ?? '' }}">
                        {{ __('Delete') }}
                    </button>
                @endif
            </div>
            <a href="{{ $url }}" target="_blank" class="d-block">
                <img src="{{ $url }}"
                     alt="{{ $attachment['original_name'] ?? __('Attachment') }}"
                     class="img-fluid rounded d-block"
                     style="max-height: 520px; width: auto; max-width: 100%;">
            </a>
        </div>
    @elseif($isExcel)
        @php
            $excelSheets = \Modules\Secretary\Support\ExcelAttachmentPreview::fromPublicPath($attachment['path'] ?? null);
        @endphp
        <div class="border rounded p-2 bg-light">
            <div class="d-flex align-items-center flex-wrap mb-2">
                <i class="fas fa-file-excel text-success mr-2"></i>
                <strong class="mr-2">{{ $attachment['original_name'] ?? __('Excel') }}</strong>
                @if($sizeKb !== null)
                    <small class="text-muted">({{ $sizeKb }} KB)</small>
                @endif
                <a href="{{ $url }}" class="btn btn-link btn-sm py-0 ml-auto" download target="_blank">{{ __('Download') }}</a>
                @if($deleteUrl)
                    <button type="button"
                            class="btn btn-link btn-sm text-danger py-0 ml-2 js-secretary-delete-attachment"
                            data-delete-url="{{ $deleteUrl }}"
                            data-filename="{{ $attachment['original_name'] ?? '' }}">
                        {{ __('Delete') }}
                    </button>
                @endif
            </div>
            @if($excelSheets)
                @foreach($excelSheets as $sheet)
                    @if(count($excelSheets) > 1)
                        <div class="small font-weight-bold mb-1">{{ $sheet['title'] }}</div>
                    @endif
                    <div class="table-responsive border rounded bg-white mb-2" style="max-height: 480px; overflow: auto;">
                        <table class="table table-sm table-bordered table-striped mb-0">
                            @foreach($sheet['rows'] as $rowIndex => $row)
                                <tr>
                                    @foreach($row as $cell)
                                        @if($rowIndex === 0)
                                            <th class="sticky-top bg-light" dir="auto">{{ $cell }}</th>
                                        @else
                                            <td dir="auto">{{ $cell }}</td>
                                        @endif
                                    @endforeach
                                </tr>
                            @endforeach
                        </table>
                    </div>
                    <small class="text-muted d-block mb-2">
                        {{ number_format($sheet['total_rows']) }} {{ __('rows') }}
                        @if($sheet['truncated'])
                            · {{ __('Preview is shortened. Download the file for the full sheet.') }}
                        @endif
                    </small>
                @endforeach
            @else
                <p class="text-muted small mb-0">{{ __('This spreadsheet could not be previewed. Download it to open in Excel.') }}</p>
            @endif
        </div>
    @elseif($isPdf)
        <div class="border rounded p-2 bg-light">
            <div class="d-flex align-items-center flex-wrap mb-2">
                <i class="fas fa-file-pdf text-danger mr-2"></i>
                <strong class="mr-2">{{ $attachment['original_name'] ?? __('PDF') }}</strong>
                @if($sizeKb !== null)
                    <small class="text-muted">({{ $sizeKb }} KB)</small>
                @endif
                <a href="{{ $url }}" class="btn btn-link btn-sm py-0 ml-auto" target="_blank">{{ __('Open') }}</a>
                <a href="{{ $url }}" class="btn btn-link btn-sm py-0 ml-2" download>{{ __('Download') }}</a>
                @if($deleteUrl)
                    <button type="button"
                            class="btn btn-link btn-sm text-danger py-0 ml-2 js-secretary-delete-attachment"
                            data-delete-url="{{ $deleteUrl }}"
                            data-filename="{{ $attachment['original_name'] ?? '' }}">
                        {{ __('Delete') }}
                    </button>
                @endif
            </div>
            <iframe src="{{ $url }}"
                    title="{{ $attachment['original_name'] ?? __('PDF') }}"
                    class="w-100 border rounded bg-white"
                    style="height: 640px;"></iframe>
        </div>
    @else
        <i class="fas fa-paperclip mr-1"></i>
        <a href="{{ $url }}" target="_blank">{{ $attachment['original_name'] }}</a>
        @if($sizeKb !== null)
            <small class="text-muted ml-2">({{ $sizeKb }} KB)</small>
        @endif
        @if($deleteUrl)
            <button type="button"
                    class="btn btn-sm btn-outline-danger ml-2 js-secretary-delete-attachment"
                    data-delete-url="{{ $deleteUrl }}"
                    data-filename="{{ $attachment['original_name'] ?? '' }}">
                <i class="fas fa-trash mr-1"></i>{{ __('Delete') }}
            </button>
        @endif
    @endif
</div>
