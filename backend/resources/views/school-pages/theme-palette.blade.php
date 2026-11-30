@if ($themePalette !== [])
  <style id="school-theme-palette">
    :root {
      @foreach ($themePalette as $name => $value)
        --color-{{ $name }}: {{ $value }};
      @endforeach
    }
  </style>
@endif
