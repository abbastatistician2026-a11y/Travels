import sys, json, time, torch, soundfile as sf
from parler_tts import ParlerTTSForConditionalGeneration
from transformers import AutoTokenizer
torch.set_num_threads(4)
M = 'ai4bharat/indic-parler-tts'
model = ParlerTTSForConditionalGeneration.from_pretrained(M).eval()
tok = AutoTokenizer.from_pretrained(M); dtok = AutoTokenizer.from_pretrained(model.config.text_encoder._name_or_path)
jobs = json.load(open(sys.argv[1]))
for j in jobs:
    t = time.time(); torch.manual_seed(j.get('seed', 1))
    d = dtok(j['desc'], return_tensors='pt'); p = tok(j['text'], return_tensors='pt')
    with torch.no_grad():
        a = model.generate(input_ids=d.input_ids, attention_mask=d.attention_mask, prompt_input_ids=p.input_ids, prompt_attention_mask=p.attention_mask, do_sample=True, temperature=j.get('temp', 0.9))
    sf.write(j['out'], a.cpu().numpy().squeeze(), model.config.sampling_rate)
    print(j['out'], round(time.time() - t, 1), 's', flush=True)
