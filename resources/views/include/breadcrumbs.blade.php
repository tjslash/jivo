@unless ($breadcrumbs->isEmpty())
    @foreach ($breadcrumbs as $breadcrumb)
        @if (!is_null($breadcrumb->url) && !$loop->last)
            <b id="crumb"><a href="{{ $breadcrumb->url }}">{{ $breadcrumb->title }}</a></b> / 
        @else
            <b id="crumb">{{ $breadcrumb->title }}</b>
        @endif
    @endforeach
@endunless