@if (session('success'))
    <p role="status" class="mb-4 rounded-lg bg-[#dcfce7] px-4 py-3 text-sm text-[#166534]">{{ session('success') }}</p>
@endif

@if (session('error'))
    <p role="alert" class="mb-4 rounded-lg bg-[#fde8e8] px-4 py-3 text-sm text-[#a61b1b]">{{ session('error') }}</p>
@endif
