(()=>{'use strict';
const cfg=window.SCTExam||{};
document.querySelectorAll('.sct-exam[data-exam-id]').forEach(root=>{
 const examId=root.dataset.examId, total=Number(root.dataset.total||0), duration=Number(root.dataset.duration||1200);
 const startPanel=root.querySelector('[data-sct-start-panel]'), startButton=root.querySelector('[data-sct-start]');
 const workspace=root.querySelector('[data-sct-workspace]'), questionHost=root.querySelector('[data-sct-question]');
 const feedbackHost=root.querySelector('[data-sct-feedback]'), controls=root.querySelector('[data-sct-controls]');
 const timer=root.querySelector('[data-sct-timer]'), progress=root.querySelector('[data-sct-progress]');
 const resultHost=root.querySelector('[data-sct-result]'), errorHost=root.querySelector('[data-sct-error]');
 const studentNameInput=root.querySelector('[data-sct-student-name]');
 const storageKey='sct-exam-attempt-'+examId;
 let token=sessionStorage.getItem(storageKey)||'', remaining=duration, interval=null, currentIndex=0, locked=false;
 const post=async(action,data={})=>{
  const body=new URLSearchParams({action,nonce:cfg.nonce||'',exam_id:examId,...data});
  const response=await fetch(cfg.ajaxUrl,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/x-www-form-urlencoded; charset=UTF-8'},body});
  const payload=await response.json();
  if(!payload.success) throw new Error(payload.data?.message||'خطایی در ارتباط با سرور رخ داد.');
  return payload.data;
 };
 const showError=message=>{errorHost.textContent=message;errorHost.hidden=false;};
 const clearError=()=>{errorHost.hidden=true;errorHost.textContent='';};
 const setBusy=busy=>{root.querySelectorAll('button').forEach(b=>b.disabled=busy);};
 const formatTime=s=>String(Math.floor(s/60)).padStart(2,'0')+':'+String(s%60).padStart(2,'0');
 const drawTimer=()=>{timer.textContent=formatTime(remaining);};
 const stopTimer=()=>{if(interval)window.clearInterval(interval);interval=null;};
 const startTimer=seconds=>{
  stopTimer();remaining=Math.max(0,Number(seconds)||0);drawTimer();
  interval=window.setInterval(async()=>{
   remaining=Math.max(0,remaining-1);drawTimer();
   if(remaining===0){stopTimer();setBusy(true);try{const data=await post('sct_exam_finish',{token});renderResult(data.result,true);}catch(e){showError(e.message);setBusy(false);}}
  },1000);
 };
 const finishNow=async()=>{if(!window.confirm('آزمون همین حالا پایان یابد و نتیجه پاسخ‌های ثبت‌شده نمایش داده شود؟'))return;setBusy(true);clearError();try{const data=await post('sct_exam_finish',{token});renderResult(data.result,false);}catch(e){showError(e.message);setBusy(false);}};
 const makeButton=(label,handler,kind='primary')=>{
  const b=document.createElement('button');b.type='button';b.className='sct-exam__button sct-exam__button--'+kind;b.textContent=label;b.addEventListener('click',handler);return b;
 };
 const showWorkspace=()=>{startPanel.hidden=true;resultHost.hidden=true;workspace.hidden=false;};
 const renderQuestion=(q,answeredFeedback=null)=>{
  if(!q||!q.question){showError('اطلاعات سؤال دریافت نشد.');return;}
  clearError();showWorkspace();locked=!!answeredFeedback;currentIndex=Number(q.index||0);
  progress.textContent='سؤال '+(currentIndex+1)+' از '+(q.total||total);
  questionHost.replaceChildren();feedbackHost.replaceChildren();controls.replaceChildren();
  const card=document.createElement('article');card.className='sct-exam__question-card';
  const heading=document.createElement('h3');heading.textContent='سؤال '+(currentIndex+1);card.appendChild(heading);
  const prompt=document.createElement('p');prompt.className='sct-exam__question-text';prompt.textContent=q.question;card.appendChild(prompt);
  const options=document.createElement('div');options.className='sct-exam__options';
  Object.entries(q.options||{}).forEach(([key,value])=>{
   const label=document.createElement('label');label.className='sct-exam__option';
   const input=document.createElement('input');input.type='radio';input.name='sct_answer';input.value=key;input.disabled=locked;
   if(answeredFeedback&&answeredFeedback.selected===key)input.checked=true;
   const text=document.createElement('span');text.textContent=key+' ـ '+value;
   label.append(input,text);options.appendChild(label);
  });
  card.appendChild(options);questionHost.appendChild(card);
  if(answeredFeedback){renderFeedback(answeredFeedback,q);return;}
  const instruction=document.createElement('p');instruction.className='sct-exam__selection-hint';instruction.textContent='با انتخاب هر گزینه، پاسخ شما بلافاصله بررسی می‌شود.';controls.appendChild(instruction);
  controls.appendChild(makeButton('پایان آزمون و مشاهده نتیجه',finishNow,'secondary'));
  options.addEventListener('change',async event=>{
   const selected=event.target;
   if(!selected||selected.type!=='radio'||!selected.checked||locked)return;
   locked=true;root.querySelectorAll('input[name="sct_answer"]').forEach(input=>input.disabled=true);setBusy(true);clearError();
   try{const data=await post('sct_exam_answer',{token,question_index:String(currentIndex),answer:selected.value});renderFeedback(data.feedback,q);}
   catch(e){locked=false;root.querySelectorAll('input[name="sct_answer"]').forEach(input=>input.disabled=false);showError(e.message);setBusy(false);}
  });
 };
 const renderFeedback=(f,q)=>{
  feedbackHost.replaceChildren();controls.replaceChildren();
  const panel=document.createElement('div');panel.className='sct-exam__feedback '+(f.correct?'is-correct':'is-wrong');
  const title=document.createElement('strong');title.textContent=f.correct?'پاسخ شما صحیح است':'پاسخ صحیح گزینه «'+f.correct_key+'» است';panel.appendChild(title);
  const answer=document.createElement('p');answer.textContent='پاسخ صحیح: '+(f.correct_label||f.correct_key);panel.appendChild(answer);
  if(f.explanation){const explanation=document.createElement('p');explanation.textContent=f.explanation;panel.appendChild(explanation);}
  if(f.reference){const ref=document.createElement('p');ref.className='sct-exam__reference';ref.textContent='مأخذ: '+f.reference;panel.appendChild(ref);}
  feedbackHost.appendChild(panel);
  const last=currentIndex+1>=Number(q.total||total);
  controls.appendChild(makeButton(last?'مشاهده نتیجه':'سؤال بعدی',async()=>{
   setBusy(true);clearError();
   try{const data=await post('sct_exam_next',{token});if(data.state==='result'){renderResult(data.result,false);return;}renderQuestion(data.question);setBusy(false);}
   catch(e){showError(e.message);setBusy(false);}
  }));
  controls.appendChild(makeButton('پایان آزمون و مشاهده نتیجه',finishNow,'secondary'));
  setBusy(false);
 };
 const renderResult=(r,expired)=>{
  stopTimer();sessionStorage.removeItem(storageKey);workspace.hidden=true;startPanel.hidden=true;resultHost.hidden=false;resultHost.replaceChildren();controls.replaceChildren();
  const title=document.createElement('h3');title.textContent=expired?'آزمون به دلیل پایان زمان بسته شد':'آزمون به پایان رسیده';resultHost.appendChild(title);
  const metrics=document.createElement('div');metrics.className='sct-exam__score-grid';
  const items=[['بدون نمره منفی',r.without_negative_percent+'٪',r.without_negative_score+' از '+r.total],['با نمره منفی',r.negative_percent+'٪',r.negative_score+' از '+r.total]];
  items.forEach(([label,value,score])=>{const box=document.createElement('div');box.className='sct-exam__score-card';const l=document.createElement('span');l.textContent=label;const v=document.createElement('strong');v.textContent=value;const s=document.createElement('small');s.textContent=score;box.append(l,v,s);metrics.appendChild(box);});
  resultHost.appendChild(metrics);
  const status=document.createElement('p');status.className='sct-exam__pass-status';status.textContent='حدنصاب قبولی: '+(Number(r.pass_percent)||60)+'٪ — وضعیت: '+(r.passed?'قبول':'نیازمند تلاش بیشتر');resultHost.appendChild(status);
  const certificate=makeButton('چاپ گواهی / ذخیره PDF',()=>{
   const win=window.open('','_blank');if(!win){showError('مرورگر اجازه باز کردن پنجره گواهی را نداد.');return;}
   const doc=win.document;doc.open();doc.write('<!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><title>گواهی آزمون</title><style>body{font-family:Tahoma,Arial,sans-serif;padding:40px;color:#171717}.certificate{border:8px double #b58a17;padding:45px;text-align:center;max-width:850px;margin:30px auto}.certificate h1{color:#8a6810}.score{font-size:38px;font-weight:bold;color:#8a6810}.brand{margin-top:40px;font-size:12px}</style></head><body><main class="certificate"><h1>گواهی نتیجه آزمون</h1><p id="name"></p><p id="exam"></p><p class="score" id="score"></p><p id="status"></p><p class="brand">Powered by SoroushTechCraft · soroushtechcraft.ir</p></main></body></html>');doc.close();
   doc.getElementById('name').textContent='شرکت‌کننده: '+(r.student_name||'بدون نام');doc.getElementById('exam').textContent='عنوان آزمون: '+(r.exam_title||'آزمون آموزشی');doc.getElementById('score').textContent='نمره: '+r.without_negative_percent+'٪';doc.getElementById('status').textContent='وضعیت: '+(r.passed?'قبول':'نیازمند تلاش بیشتر');win.focus();win.print();
  },'secondary');resultHost.appendChild(certificate);
  const chartWrap=document.createElement('div');chartWrap.className='sct-exam__chart-wrap';
  const chart=document.createElement('div');chart.className='sct-exam__pie';const c=100*r.correct/Math.max(1,r.total),w=100*r.wrong/Math.max(1,r.total);
  chart.style.background='conic-gradient(#00e676 0% '+c+'%,#ef6262 '+c+'% '+(c+w)+'%,#65746a '+(c+w)+'% 100%)';
  const legend=document.createElement('ul');legend.className='sct-exam__legend';
  [['صحیح',r.correct],['غلط',r.wrong],['بی‌پاسخ',r.unanswered]].forEach(([label,n],i)=>{const li=document.createElement('li');li.textContent=label+': '+n;legend.appendChild(li);});
  chartWrap.append(chart,legend);resultHost.appendChild(chartWrap);
  const note=document.createElement('p');note.className='sct-exam__scoring-note';note.textContent='روش محاسبه نمره منفی: به ازای هر پاسخ غلط، به اندازه معکوسِ (تعداد گزینه‌ها منهای یک) از نمره کسر شده است؛ پاسخ بی‌پاسخ نمره منفی ندارد. درصد نهایی کمتر از صفر، صفر نمایش داده می‌شود.';resultHost.appendChild(note);
  resultHost.appendChild(makeButton('شرکت مجدد در آزمون',async()=>{token='';sessionStorage.removeItem(storageKey);resultHost.hidden=true;startPanel.hidden=false;clearError();setBusy(false);},'secondary'));
  setBusy(false);
 };
 const begin=async()=>{
  clearError();setBusy(true);
  try{const data=await post('sct_exam_start',{student_name:studentNameInput?studentNameInput.value.trim():''});token=data.token;sessionStorage.setItem(storageKey,token);showWorkspace();renderQuestion(data.question);setBusy(false);startTimer(data.remaining);}
  catch(e){showError(e.message);setBusy(false);}
 };
 startButton.addEventListener('click',begin);
 const resume=async()=>{
  if(!token)return;
  try{const data=await post('sct_exam_resume',{token});showWorkspace();renderQuestion(data.question,data.state==='answered'?data.feedback:null);startTimer(data.remaining);}
  catch(e){sessionStorage.removeItem(storageKey);token='';showError(e.message);}
 };
 if(token)resume();
});
})();