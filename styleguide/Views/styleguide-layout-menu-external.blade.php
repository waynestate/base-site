@extends('layouts.' . (!empty($base['layout']) ? $base['layout'] : 'main'))

@section('content')
    @include('partials.page-title', ['title' => $base['page']['title']])

    <div class="content">
        <p>Links and buttons given the <code>external</code> class will display an external link icon. A screen reader will read "(external link)" after the link.</p>

        <h2>External text links</h2>
        <p>Visit <a href="//wayne.edu/apply" class="external">Wayne.edu</a> to apply.</p>
        <p>We offer a <a href="//go.wayne.edu/webtraining" class="external">CMS self-paced web training</a> that covers how to edit and manage the content on your site.</p>

        <h2>Button variations</h2>
        <p class="mb-6">Example buttons with the "external" class applied:</p>

        <div style="display: grid; 
                    grid-template-columns: minmax(200px, 30%) 1fr;
                    column-gap: 1.5rem;
                    row-gap: 1rem;
                    align-items: start;
                    font-size: 20px;
        ">
<a href="#standard-button" class="button external">Standard button</a>
<pre>{!! htmlspecialchars('<a href="#" class="button external">My button</a>') !!}</pre>

<a href="#standard-button" class="button external">Standard button with text that wraps to a new line.</a>
<pre>{!! htmlspecialchars('<a href="#" class="button external">My button</a>') !!}</pre>

<a href="#green-button" class="green-button external">Green button</a>
<pre>{!! htmlspecialchars('<a href="#" class="green-button external">My button</a>') !!}</pre>

<a href="#green-gradient-button" class="green-gradient-button external">Green gradient button</a>
<pre>{!! htmlspecialchars('<a href="#" class="green-gradient-button external">My button</a>') !!}</pre>

<a href="#gold-button" class="gold-button external">Gold button</a>
<pre>{!! htmlspecialchars('<a href="#" class="gold-button external">My button</a>') !!}</pre>

<a href="#gold-gradient-button" class="gold-gradient-button external">Gold gradient button</a>
<pre>{!! htmlspecialchars('<a href="#" class="gold-gradient-button external">My button</a>') !!}</pre>

<a href="#gold-gradient-button" class="button text-base external">Content text button</a>
<pre>{!! htmlspecialchars('<a href="#" class="button text-base external">My button</a>') !!}</pre>

<a href="#gold-gradient-button" class="button text-lg external ">Large text button</a>
<pre>{!! htmlspecialchars('<a href="#" class="button text-lg external">My button</a>') !!}</pre>

<a href="#gold-gradient-button" class="button text-xl external">XL text button</a>
<pre>{!! htmlspecialchars('<a href="#" class="button text-xl external">My button</a>') !!}</pre>

<a href="#" class="button external">
    <div class="button__title">Two line button</div>
    <div class="button__excerpt">Subtext</div>
</a>
<pre>
{!! htmlspecialchars('<a href="#" class="button external">
    <strong class="button__title">Two line button</strong>
    <em class="button__excerpt">Subtext</em>
</a>') !!}
</pre>

<a href="#" class="button external">
    <img src="/styleguide/image/50x50" alt="" class="button__image">
    <div class="button__title">Icon button</div>
    <div class="button__excerpt">Subtext</div>
</a>
<pre>
{!! htmlspecialchars('<a href="#" class="button external">
    <img src="/styleguide/image/50x50" alt="" class="button__image">
    <strong class="button__title">Two line button</strong>
    <em class="button__excerpt">Subtext</em>
</a>') !!}
</pre>

    </div>
@endsection
