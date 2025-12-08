<h2>{{ $person->name }} is getting popular 🎉</h2>
<p>Likes: {{ $person->likes()->where('is_like', true)->count() }}</p>
<p>Location: {{ $person->location }}</p>
