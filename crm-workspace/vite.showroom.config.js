import {defineConfig} from 'vite';

// Compile the live customer panels against an in-memory transport. Never send a preview request to WordPress.
export default defineConfig({
  publicDir:false,
  define:{'process.env.NODE_ENV':'"production"'},
  plugins:[{name:'showroom-data',enforce:'pre',transform(code,id){
    if(/\/src\/wp-(request.js|care.jsx)$/.test(id)){
      if(!code.includes('await fetch(')) throw Error('Check preview transport in '+id);
      return code.replaceAll('await fetch(', 'await window.TSPreview.request(');
    }
  }}],
  build:{outDir:'../takeaway-showroom/demo/releases/care-20261217',emptyOutDir:false,
    lib:{entry:'src/showroom-care.jsx',name:'TSPreview',formats:['iife'],fileName:()=>'desk.js',cssFileName:'desk'}}
});
