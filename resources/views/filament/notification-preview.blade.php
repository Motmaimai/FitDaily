<div class="space-y-4">
    <div>
        <p class="text-sm text-gray-500">Tiêu đề</p>
        <p class="font-semibold">{{ $message['subject'] }}</p>
    </div>
    <iframe title="Xem trước email" sandbox
        style="width:100%;height:570px;border:1px solid #e2e7df;border-radius:12px;background:#f6f7f2;"
        srcdoc="{{ view('mail.branded', $message['data'])->render() }}"></iframe>
</div>
