<dl class="edulaw-writing-guide-items">
    @foreach ($items ?? \App\Support\WritingGuide::items() as $item)
        <div>
            <dt>{{ $item['part'] }}</dt>
            <dd>
                <strong>{{ $item['target'] }}</strong>
                <ul>
                    @foreach ($item['tips'] as $tip)
                        <li>{{ $tip }}</li>
                    @endforeach
                </ul>
            </dd>
        </div>
    @endforeach
</dl>
