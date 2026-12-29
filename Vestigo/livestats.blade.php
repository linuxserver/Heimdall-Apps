@if ($week !== null)
<ul class="livestats">
    <li>
        <span class="title">This week</span>
        <strong>{{ $week }}</strong>
    </li>
    <li>
        <span class="title">Streak</span>
        <strong>{{ $streak }}</strong>
    </li>
</ul>
@endif
