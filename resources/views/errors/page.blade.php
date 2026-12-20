<!DOCTYPE html>
<html lang="en">
<head><x-head :title="$heading" /></head>
<body><main class="error-page"><x-logo /><h1>{{ $heading }}</h1><p class="muted">{{ $message }}</p><a class="button" href="{{ url('/dashboard') }}">Go to dashboard</a></main></body>
</html>
