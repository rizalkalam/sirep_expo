<section id="sanggahan" class="kartu space-y-6 p-4 lg:p-6">
    <h2 class="judul-kartu">Sanggahan</h2>

    @foreach ($submission->disputes as $dispute)
        <x-sanggahan :dispute="$dispute" />
    @endforeach

    @if ($sanggahanDitutup)
        <p class="text-teks-redup">{{ $sanggahanDitutup }}</p>
    @else
        <form method="post" action="{{ route('kelompok.sanggahan', $group->token) }}" class="space-y-4">
            @csrf
            <x-isian name="sanggahan" label="Apa yang tidak sesuai?" type="textarea" rows="4" maxlength="2000" required
                :hint="'Balasan panitia tampil di halaman ini.'.($semester->disputeDeadline() ? ' Kirim paling lambat '.$semester->disputeDeadline()->format('d/m/Y').'.' : '')" />
            <button class="tombol tombol-utama w-full lg:w-auto">Kirim sanggahan</button>
        </form>
    @endif
</section>
