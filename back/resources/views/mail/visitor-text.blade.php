{!! $title !!}

{!! $greeting !!}
@foreach ($lines as $line)
{!! $line !!}
@endforeach

{!! $workLabel !!}: {!! $work !!}
@if ($wa)
{!! $waLabel !!}: {!! $wa !!}
@endif

--
{!! $brand !!} — {!! $role !!}
{!! $note !!}
