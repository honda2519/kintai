{{-- ロゴ代わりのリアルタイム・デジタル時計(ブラウザの時刻を1秒ごとに更新)。呼び出し側のサイズ指定は使わない --}}
<span
    x-data="{
        now: new Date(),
        days: ['日', '月', '火', '水', '木', '金', '土'],
        pad(n) { return String(n).padStart(2, '0'); },
        get time() { return this.pad(this.now.getHours()) + ':' + this.pad(this.now.getMinutes()) + ':' + this.pad(this.now.getSeconds()); },
        get date() { return (this.now.getMonth() + 1) + '/' + this.now.getDate() + '(' + this.days[this.now.getDay()] + ')'; },
        init() { setInterval(() => { this.now = new Date(); }, 1000); }
    }"
    role="timer"
    aria-label="現在の時刻"
    class="inline-flex flex-col items-center rounded-md bg-gray-900 px-3 py-1 font-mono leading-tight text-emerald-400 shadow-inner"
>
    <span class="text-[11px] tracking-wider text-emerald-300/70" x-text="date">--/--</span>
    <span class="text-xl font-semibold tabular-nums tracking-widest" x-text="time">--:--:--</span>
</span>
