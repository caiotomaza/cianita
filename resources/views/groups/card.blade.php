<article class="group-card">
    <a class="group-card-link" href="{{ $inspection ? route('groups.inspect', $group->id) : route('groups.show', $group->id) }}">
        <span class="group-card-heading"><span class="group-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($group->name, 0, 1)) }}</span><strong>{{ $group->name }}</strong></span>
        <span class="group-card-role">{{ $inspection ? 'Consulta administrativa' : ['owner'=>'Proprietário','manager'=>'Gestor','member'=>'Membro'][$group->role] }}{{ $group->archived_at ? ' · Arquivado' : '' }}</span>
        <span class="group-card-owner"><small>Proprietário</small><span>{{ $group->owner_name ?? 'Indisponível' }}</span></span>
        <span class="group-card-bottom"><span class="group-avatar-stack" aria-hidden="true">@foreach($group->members as $member)<span class="member-avatar">{{ mb_strtoupper(mb_substr($member->name, 0, 1)) }}@if($member->has_avatar)<img alt="" src="{{ url('/groups/'.$group->id.'/members/'.$member->user_id.'/avatar') }}">@endif</span>@endforeach</span><small>{{ $group->member_count }} {{ $group->member_count === 1 ? 'membro' : 'membros' }}</small><span class="group-card-arrow" aria-hidden="true"><svg class="app-icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M9 5l7 7-7 7"/></svg></span></span>
    </a>
</article>
