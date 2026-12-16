@extends('layouts.' . (!empty($base['layout']) ? $base['layout'] : 'main'))

@section('content')
    @include('partials.page-title', ['title' => $base['page']['title']])

    <div class="content">
        <p>Any of these button styles can be used in all of the following examples.</p>

        <div class="sg-button-layout">
<a href="#standard-button" class="button ">Standard button</a>
<pre>{!! htmlspecialchars('<a href="#" class="button">My button</a>') !!}</pre>

<a href="#green-button" class="green-button ">Green button</a>
<pre>{!! htmlspecialchars('<a href="#" class="green-button">My button</a>') !!}</pre>

<a href="#green-gradient-button" class="green-gradient-button ">Green gradient button</a>
<pre>{!! htmlspecialchars('<a href="#" class="green-gradient-button">My button</a>') !!}</pre>

<a href="#gold-button" class="gold-button ">Gold button</a>
<pre>{!! htmlspecialchars('<a href="#" class="gold-button">My button</a>') !!}</pre>

<a href="#gold-gradient-button" class="gold-gradient-button ">Gold gradient button</a>
<pre>{!! htmlspecialchars('<a href="#" class="gold-gradient-button">My button</a>') !!}</pre>
        </div>

        <h2>Button text size variations</h2>
        <p>Add class "text-base", "text-lg" or "text-xl" to your button.</p>

        <div class="sg-button-layout">
<a href="#gold-gradient-button" class="button text-base ">Content text button</a>
<pre>{!! htmlspecialchars('<a href="#" class="button text-base">My button</a>') !!}</pre>

<a href="#gold-gradient-button" class="button text-lg  ">Large text button</a>
<pre>{!! htmlspecialchars('<a href="#" class="button text-lg">My button</a>') !!}</pre>

<a href="#gold-gradient-button" class="button text-xl ">XL text button</a>
<pre>{!! htmlspecialchars('<a href="#" class="button text-xl">My button</a>') !!}</pre>
        </div>

        <h2>Button with two lines</h2>
        <p>Notice the addition of the "button--two-line" class. You must contain each line within &lt;em&gt; &lt;/em&gt; when using this style in the CMS.</p>

        <div class="sg-button-layout">
<a href="#" class="button ">
    <div class="button__title">Two line button</div>
    <div class="button__excerpt">Subtext</div>
</a>
<pre>
{!! htmlspecialchars('<a href="#" class="button">
    <strong class="button__title">Two line button</strong>
    <em class="button__excerpt">Subtext</em>
</a>') !!}
</pre>
        </div>

        <h2>Button with an icon</h2>
        <p>Your icon must be an SVG or 50x50 pixels and must match the text color.</p>

        <div class="sg-button-layout">
<a href="#" class="button ">
    <img src="/styleguide/image/50x50" alt="" class="button__image">
    <div class="button__title">Two line button</div>
    <div class="button__excerpt">Subtext</div>
</a>
<pre>
{!! htmlspecialchars('<a href="#" class="button">
    <img src="/styleguide/image/50x50" alt="" class="button__image">
    <strong class="button__title">Two line button</strong>
    <em class="button__excerpt">Subtext</em>
</a>') !!}
</pre>
        </div>

        <h2>Buttons in a group</h2>
        <p>Do not mix colors or styles in this presentation.</p>

<div class="grid-three-col-layout mt-4 mb-2 gap-x-4 gap-y-2">
    <a href="#" class="button text-lg ">Large text button</a>
    <a href="#" class="button text-lg ">Large text button</a>
</div>
<pre>
{!! htmlspecialchars('<div class="grid-three-col-layout my-4 gap-x-4 gap-y-2">
    <a href="#" class="button text-lg">Large text button</a>
    <a href="#" class="button text-lg">Large text button</a>
    <a href="#" class="button text-lg">Large text button</a>
</div>') !!}
</pre>
        </div>
@endsection
