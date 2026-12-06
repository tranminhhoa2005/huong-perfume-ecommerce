document.addEventListener('DOMContentLoaded',()=>{
  const csrf=document.querySelector('meta[name="csrf-token"]')?.content||'';const BASE=(document.querySelector('meta[name="app-base"]')?.content||'').replace(/\/$/,'');const readJson=async r=>{const t=await r.text();try{return JSON.parse(t);}catch(e){throw new Error('Phản hồi không hợp lệ (HTTP '+r.status+', '+(r.url||'').replace(location.origin,'')+'): '+t.replace(/\s+/g,' ').trim().slice(0,140));}};
  document.querySelectorAll('input[type="file"][data-max-files]').forEach(input=>input.addEventListener('change',()=>{const max=Number(input.dataset.maxFiles)||3;if(input.files.length>max){alert(`Chỉ được tải tối đa ${max} ảnh.`);input.value='';}}));
  const showToast=(message,isError=false)=>{let toast=document.getElementById('huong-toast');if(!toast){toast=document.createElement('div');toast.id='huong-toast';toast.className='huong-toast';toast.setAttribute('role','status');document.body.appendChild(toast);}toast.textContent=message;toast.classList.toggle('is-error',isError);toast.classList.add('visible');clearTimeout(window.__huongToastTimer);window.__huongToastTimer=setTimeout(()=>toast.classList.remove('visible'),3000);};
  const hero=document.querySelector('.hero-swiper');if(hero&&window.Swiper)new Swiper(hero,{loop:hero.querySelectorAll('.swiper-slide').length>1,autoplay:hero.querySelectorAll('.swiper-slide').length>1?{delay:5500,disableOnInteraction:false}:false,speed:700,pagination:{el:hero.querySelector('.swiper-pagination'),clickable:true},navigation:{nextEl:hero.querySelector('.swiper-button-next'),prevEl:hero.querySelector('.swiper-button-prev')}});
  document.querySelectorAll('.needs-validation').forEach(form=>form.addEventListener('submit',event=>{const password=form.querySelector('[name="password"]'),confirm=form.querySelector('[name="password_confirmation"]');if(password&&confirm)confirm.setCustomValidity(password.value===confirm.value?'':'Mật khẩu xác nhận không khớp.');if(!form.checkValidity()){event.preventDefault();event.stopPropagation();}form.classList.add('was-validated');}));
  document.querySelectorAll('.newsletter-form').forEach(form=>form.addEventListener('submit',async event=>{event.preventDefault();const button=form.querySelector('button[type="submit"],button:not([type])'),message=form.parentElement.querySelector('.newsletter-message');if(!form.reportValidity())return;if(button)button.disabled=true;try{const response=await fetch(form.action,{method:'POST',headers:{'X-Requested-With':'XMLHttpRequest','Accept':'application/json'},body:new FormData(form)});const result=await readJson(response);if(message){message.textContent=result.message||'Đã xử lý yêu cầu.';message.style.color=result.ok?'#4d7b54':'#b34236';}if(result.ok)form.reset();}catch(error){if(message)message.textContent='Không thể kết nối. Vui lòng thử lại.';}finally{if(button)button.disabled=false;}}));
  // Trang chi tiết: ảnh, biến thể, thêm giỏ, yêu thích và chia sẻ.
  const detail=document.querySelector('.product-detail');
  if(detail){const mainImage=document.getElementById('main-product-image');detail.querySelectorAll('.product-thumbnail').forEach(button=>button.addEventListener('click',()=>{if(mainImage){mainImage.src=button.dataset.imageSrc;detail.querySelectorAll('.product-thumbnail').forEach(b=>b.classList.toggle('active',b===button));}}));
    const radios=detail.querySelectorAll('input[name="variant_id"]');const updateVariant=async radio=>{detail.querySelectorAll('.variant-option').forEach(label=>label.classList.toggle('selected',label.contains(radio)));try{const endpoint=document.querySelector('[data-variant-url]')?.dataset.variantUrl||BASE+'/api/products/variant';const url=new URL(endpoint,location.origin);url.searchParams.set('product_id',detail.dataset.productId);url.searchParams.set('variant_id',radio.value);const response=await fetch(url,{headers:{Accept:'application/json'}}),data=await readJson(response);if(!response.ok)throw new Error(data.error||'Không tải được biến thể');document.getElementById('variant-price').textContent=data.price_formatted;const compare=document.getElementById('variant-compare');compare.hidden=!data.compare_price_formatted;compare.textContent=data.compare_price_formatted||'';const stock=document.getElementById('stock-message');stock.textContent=data.variant.stock_quantity>0?'Còn '+data.variant.stock_quantity+' sản phẩm trong kho':'Tạm hết hàng';stock.classList.toggle('out-of-stock',!data.in_stock);document.getElementById('add-cart-button').disabled=!data.in_stock;document.getElementById('buy-now-button').disabled=!data.in_stock;}catch(error){showToast(error.message,true);}};radios.forEach(radio=>radio.addEventListener('change',()=>updateVariant(radio)));
    const form=document.getElementById('add-cart-form');form?.addEventListener('submit',async event=>{event.preventDefault();const variant=form.querySelector('[name="variant_id"]:checked');if(!variant)return;const body=new FormData();body.append('_token',csrf);body.append('variant_id',variant.value);try{const response=await fetch(BASE+'/api/cart/add',{method:'POST',headers:{Accept:'application/json','X-CSRF-TOKEN':csrf},body}),data=await readJson(response);if(!response.ok){if(data.login_url){location.href=data.login_url;return;}throw new Error(data.error||'Không thể thêm sản phẩm');}document.querySelectorAll('.count-badge').forEach(b=>b.textContent=data.cart_count);showToast(data.message);}catch(error){showToast(error.message,true);}});
    document.getElementById('buy-now-button')?.addEventListener('click',async()=>{const variant=form?.querySelector('[name="variant_id"]:checked');if(!variant)return;const body=new FormData();body.append('_token',csrf);body.append('variant_id',variant.value);try{const response=await fetch(BASE+'/api/cart/add',{method:'POST',headers:{Accept:'application/json','X-CSRF-TOKEN':csrf},body}),data=await readJson(response);if(!response.ok){if(data.login_url){location.href=data.login_url;return;}throw new Error(data.error||'Không thể thêm sản phẩm');}location.href=BASE+'/thanh-toan';}catch(error){showToast(error.message,true);}});
    document.getElementById('wishlist-toggle')?.addEventListener('click',async event=>{const button=event.currentTarget,body=new FormData();body.append('_token',csrf);body.append('product_id',button.dataset.productId);try{const response=await fetch(BASE+'/yeu-thich/toggle',{method:'POST',headers:{Accept:'application/json','X-CSRF-TOKEN':csrf},body}),data=await readJson(response);if(!response.ok){if(data.login_url)location.href=data.login_url;throw new Error(data.error||'Không thể cập nhật yêu thích');}button.classList.toggle('active',data.active);button.innerHTML='<i class="bi '+(data.active?'bi-heart-fill':'bi-heart')+' me-1"></i>'+(data.active?'Đã yêu thích':'Yêu thích');showToast(data.message);}catch(error){showToast(error.message,true);}});
    document.getElementById('share-product')?.addEventListener('click',async()=>{try{if(navigator.share)await navigator.share({title:document.title,text:detail.querySelector('h1')?.textContent||'',url:location.href});else if(navigator.clipboard?.writeText){await navigator.clipboard.writeText(location.href);showToast('Đã sao chép liên kết sản phẩm.');}else window.prompt('Sao chép liên kết sản phẩm:',location.href);}catch(error){if(error.name!=='AbortError')showToast('Không thể chia sẻ liên kết.',true);}});
  }
  // Nút thêm giỏ nhanh dùng biến thể nhỏ nhất còn hàng; khách vẫn chọn được dung tích ở trang chi tiết.
  document.querySelectorAll('.quick-add').forEach(button=>button.addEventListener('click',async()=>{const body=new FormData();body.append('_token',csrf);body.append('product_id',button.dataset.productId);try{const response=await fetch(BASE+'/api/cart/add',{method:'POST',headers:{Accept:'application/json','X-CSRF-TOKEN':csrf},body}),data=await readJson(response);if(!response.ok){if(data.login_url){location.href=data.login_url;return;}throw new Error(data.error||'Không thể thêm vào giỏ');}document.querySelectorAll('.count-badge').forEach(b=>b.textContent=data.cart_count);showToast(data.message);}catch(error){showToast(error.message,true);}}));
  document.querySelectorAll('.wishlist-btn').forEach(button=>button.addEventListener('click',async()=>{const card=button.closest('.product-card'),productId=card?.querySelector('.quick-add')?.dataset.productId;if(!productId)return;const body=new FormData();body.append('_token',csrf);body.append('product_id',productId);try{const response=await fetch(BASE+'/yeu-thich/toggle',{method:'POST',headers:{Accept:'application/json','X-CSRF-TOKEN':csrf},body}),data=await readJson(response);if(!response.ok){if(data.login_url)location.href=data.login_url;throw new Error(data.error||'Không thể cập nhật yêu thích');}button.classList.toggle('active',data.active);button.innerHTML='<i class="bi '+(data.active?'bi-heart-fill':'bi-heart')+'"></i>';showToast(data.message);}catch(error){showToast(error.message,true);}}));
  // Autocomplete debounce 300 ms, tối thiểu hai ký tự.
  const search=document.querySelector('#siteSearch'),suggestions=document.querySelector('#searchSuggestions');let timer=null;if(search&&suggestions){search.addEventListener('input',()=>{const q=search.value.trim();clearTimeout(timer);if(q.length<2){suggestions.replaceChildren();suggestions.hidden=true;return;}timer=setTimeout(async()=>{try{const endpoint=search.dataset.autocompleteUrl||BASE+'/api/products/search',response=await fetch(endpoint+'?q='+encodeURIComponent(q),{headers:{Accept:'application/json'}}),data=await readJson(response);suggestions.replaceChildren();(data.items||[]).forEach(item=>{const link=document.createElement('a');link.href=BASE+'/san-pham/'+encodeURIComponent(item.slug);link.className='search-suggestion-item search-product-suggestion';const img=document.createElement('img');img.src=item.thumbnail;img.alt='';img.loading='lazy';const info=document.createElement('span'),title=document.createElement('strong'),price=document.createElement('small');title.textContent=item.name;price.textContent=item.price_formatted||'';info.append(title,price);link.append(img,info);suggestions.append(link);});if(!data.items?.length){const empty=document.createElement('div');empty.className='search-suggestion-item';empty.textContent='Không tìm thấy sản phẩm phù hợp.';suggestions.append(empty);}suggestions.hidden=false;}catch(error){suggestions.hidden=true;}},300);});document.addEventListener('click',event=>{if(!suggestions.contains(event.target)&&event.target!==search)suggestions.hidden=true;});}

  // Giỏ hàng: thay đổi số lượng/xóa và áp dụng coupon qua JSON endpoint.
  const formatVnd=value=>new Intl.NumberFormat('vi-VN',{style:'currency',currency:'VND',maximumFractionDigits:0}).format(Number(value)||0);
  const setCartBadge=count=>document.querySelectorAll('.count-badge').forEach(b=>b.textContent=String(count));
  const cartPage=document.querySelector('.cart-page');
  if(cartPage){
    const feedback=document.getElementById('cart-feedback');
    const couponFeedback=document.getElementById('coupon-feedback');
    const report=(message,isError=false)=>{if(feedback){feedback.textContent=message;feedback.classList.remove('d-none','alert-success','alert-danger');feedback.classList.add(isError?'alert-danger':'alert-success');}showToast(message,isError);};
    const updateSummary=(subtotal,discount)=>{
      const subtotalNode=document.getElementById('cart-subtotal'),discountNode=document.getElementById('cart-discount'),totalNode=document.getElementById('cart-total');
      if(subtotalNode){subtotalNode.dataset.value=String(subtotal);subtotalNode.textContent=formatVnd(subtotal);}
      if(discountNode){discountNode.dataset.value=String(discount);discountNode.textContent='−'+formatVnd(discount);}
      if(totalNode)totalNode.textContent=formatVnd(Math.max(0,subtotal-discount));
      document.dispatchEvent(new CustomEvent('cart:updated',{detail:{subtotal,discount}}));
    };
    const postCart=async(action,fields)=>{
      const body=new FormData();body.append('_token',csrf);Object.entries(fields).forEach(([key,value])=>body.append(key,String(value)));
      const response=await fetch(action,{method:'POST',headers:{Accept:'application/json','X-CSRF-TOKEN':csrf},body});
      const data=await readJson(response);if(!response.ok)throw new Error(data.error||'Không thể cập nhật giỏ hàng.');return data;
    };
    cartPage.querySelectorAll('[data-cart-step]').forEach(button=>button.addEventListener('click',async()=>{
      const row=button.closest('[data-cart-row]'),input=row?.querySelector('[data-cart-quantity]');if(!row||!input)return;
      const next=Math.max(1,Math.min(Number(input.max)||99,(Number(input.value)||1)+Number(button.dataset.cartStep)));
      if(next===Number(input.value))return;
      button.disabled=true;
      try{const data=await postCart(BASE+'/gio-hang/cap-nhat',{variant_id:row.dataset.variantId,quantity:next});input.value=String(next);const line=row.querySelector('[data-cart-line-total]');if(data.unit_price!==undefined)row.dataset.unitPrice=String(data.unit_price);if(line)line.textContent=formatVnd(data.line_total!==undefined?data.line_total:Number(row.dataset.unitPrice)*next);const discount=Number(data.discount ?? document.getElementById('cart-discount')?.dataset.value ?? 0);updateSummary(data.subtotal,discount);if(data.coupon_removed){const feedback=document.getElementById('coupon-feedback');if(feedback){feedback.textContent='Mã giảm giá đã được gỡ vì đơn hàng không còn đủ điều kiện.';feedback.className='small mb-3 text-warning';}const field=document.getElementById('coupon-code');if(field)field.value='';document.getElementById('remove-coupon-button')?.classList.add('d-none');}setCartBadge(data.cart_count);report(data.message||'Đã cập nhật giỏ hàng.');}
      catch(error){report(error.message,true);}finally{button.disabled=false;}
    }));
    cartPage.querySelectorAll('[data-cart-quantity]').forEach(input=>input.addEventListener('change',async()=>{
      const row=input.closest('[data-cart-row]');if(!row)return;const next=Math.max(1,Math.min(Number(input.max)||99,Number.parseInt(input.value,10)||1));input.value=String(next);
      try{const data=await postCart(BASE+'/gio-hang/cap-nhat',{variant_id:row.dataset.variantId,quantity:next});const line=row.querySelector('[data-cart-line-total]');if(data.unit_price!==undefined)row.dataset.unitPrice=String(data.unit_price);if(line)line.textContent=formatVnd(data.line_total!==undefined?data.line_total:Number(row.dataset.unitPrice)*next);const discount=Number(data.discount ?? document.getElementById('cart-discount')?.dataset.value ?? 0);updateSummary(data.subtotal,discount);if(data.coupon_removed){const feedback=document.getElementById('coupon-feedback');if(feedback){feedback.textContent='Mã giảm giá đã được gỡ vì đơn hàng không còn đủ điều kiện.';feedback.className='small mb-3 text-warning';}const field=document.getElementById('coupon-code');if(field)field.value='';document.getElementById('remove-coupon-button')?.classList.add('d-none');}setCartBadge(data.cart_count);report(data.message||'Đã cập nhật giỏ hàng.');}catch(error){report(error.message,true);}
    }));
    cartPage.querySelectorAll('[data-cart-remove]').forEach(button=>button.addEventListener('click',async()=>{
      const row=button.closest('[data-cart-row]');if(!row)return;button.disabled=true;
      try{await postCart(BASE+'/gio-hang/xoa',{variant_id:row.dataset.variantId});location.reload();}catch(error){report(error.message,true);button.disabled=false;}
    }));
    document.getElementById('apply-coupon-form')?.addEventListener('submit',async event=>{
      event.preventDefault();const form=event.currentTarget,button=form.querySelector('button[type="submit"]'),code=form.querySelector('[name="code"]')?.value.trim()||'';if(!code){if(couponFeedback){couponFeedback.textContent='Hãy nhập mã giảm giá.';couponFeedback.className='small mb-3 text-danger';}return;}if(button)button.disabled=true;
      try{const data=await postCart(BASE+'/ma-giam-gia/apply',{code});if(couponFeedback){couponFeedback.textContent=data.message+' Mã: '+data.code+'.';couponFeedback.className='small mb-3 text-success';}document.getElementById('remove-coupon-button')?.classList.remove('d-none');updateSummary(data.subtotal,Number(data.discount)||0);report(data.message||'Đã áp dụng mã.');}
      catch(error){if(couponFeedback){couponFeedback.textContent=error.message;couponFeedback.className='small mb-3 text-danger';}const subtotal=Number(document.getElementById('cart-subtotal')?.dataset.value||0);document.getElementById('remove-coupon-button')?.classList.add('d-none');updateSummary(subtotal,0);report(error.message,true);}
      finally{if(button)button.disabled=false;}
    });
    document.getElementById('remove-coupon-button')?.addEventListener('click',async event=>{
      const button=event.currentTarget;button.disabled=true;try{const data=await postCart(BASE+'/ma-giam-gia/remove',{});const field=document.getElementById('coupon-code');if(field)field.value='';if(couponFeedback){couponFeedback.textContent=data.message;couponFeedback.className='small mb-3 text-muted';}updateSummary(Number(data.subtotal)||0,0);button.classList.add('d-none');report(data.message);}catch(error){report(error.message,true);button.disabled=false;}
    });
  }

  // Địa chỉ ba cấp qua API legacy v1 của provinces.open-api.vn; lựa chọn được lưu bằng tên để snapshot dễ đọc.
  const checkoutPage=document.querySelector('.checkout-page');
  if(checkoutPage){
    const api=(checkoutPage.dataset.provinceApi||'https://provinces.open-api.vn/api/v1').replace(/\/$/,''),provinceSelect=document.getElementById('province-select'),districtSelect=document.getElementById('district-select'),wardSelect=document.getElementById('ward-select');
    const quoteBox=document.getElementById('shipping-quote'),shippingNode=document.getElementById('checkout-shipping'),totalNode=document.getElementById('checkout-total');
    const subtotal=Number(document.getElementById('checkout-subtotal')?.dataset.value||0),discount=Number(document.getElementById('checkout-discount')?.dataset.value||0);let shipping=0;
    const makeOption=(name,code)=>{const opt=document.createElement('option');opt.value=name;opt.textContent=name;if(code!==undefined)opt.dataset.code=String(code);return opt;};
    const placeholder=(select,text,disabled=true)=>{select.replaceChildren(makeOption(text,''));select.value='';select.disabled=disabled;};
    const loadWards=async(districtCode,selectedName='')=>{
      placeholder(wardSelect,'Đang tải phường/xã…');if(!districtCode){placeholder(wardSelect,'Chọn quận/huyện trước');return;}
      const response=await fetch(`${api}/d/${encodeURIComponent(districtCode)}?depth=2`,{headers:{Accept:'application/json'}});if(!response.ok)throw new Error('Không tải được danh sách phường/xã.');const data=await readJson(response);placeholder(wardSelect,'Chọn phường/xã',false);
      (data.wards||[]).forEach(ward=>wardSelect.add(makeOption(ward.name,ward.code)));
      if(selectedName)wardSelect.value=selectedName;
    };
    const loadDistricts=async(provinceCode,selectedDistrict='',selectedWard='')=>{
      placeholder(districtSelect,'Đang tải quận/huyện…');placeholder(wardSelect,'Chọn quận/huyện trước');if(!provinceCode){placeholder(districtSelect,'Chọn tỉnh/thành trước');return;}
      const response=await fetch(`${api}/p/${encodeURIComponent(provinceCode)}?depth=2`,{headers:{Accept:'application/json'}});if(!response.ok)throw new Error('Không tải được danh sách quận/huyện.');const data=await readJson(response);placeholder(districtSelect,'Chọn quận/huyện',false);
      (data.districts||[]).forEach(district=>districtSelect.add(makeOption(district.name,district.code)));
      if(selectedDistrict){districtSelect.value=selectedDistrict;const selected=districtSelect.selectedOptions[0];if(selected?.dataset.code)await loadWards(selected.dataset.code,selectedWard);}
    };
    const updateShipping=async()=>{
      const province=provinceSelect?.value||'';if(!province){shipping=0;if(shippingNode)shippingNode.textContent='Tính theo địa chỉ';if(totalNode)totalNode.textContent=formatVnd(Math.max(0,subtotal-discount));if(quoteBox)quoteBox.innerHTML='<span class="text-muted">Chọn tỉnh/thành để tính phí vận chuyển.</span>';return;}
      if(quoteBox)quoteBox.textContent='Đang tính phí vận chuyển…';
      try{const endpoint=checkoutPage.dataset.shippingUrl||BASE+'/api/phi-van-chuyen',url=new URL(endpoint,location.origin);url.searchParams.set('province',province);const response=await fetch(url,{headers:{Accept:'application/json'}}),data=await readJson(response);if(!response.ok)throw new Error(data.error||'Không tính được phí vận chuyển.');shipping=Number(data.shipping_fee)||0;if(shippingNode)shippingNode.textContent=data.shipping_formatted||formatVnd(shipping);if(totalNode)totalNode.textContent=formatVnd(Math.max(0,subtotal-discount+shipping));if(quoteBox){quoteBox.innerHTML='';const text=document.createElement('span');text.textContent=data.free_shipping?'Mã giảm giá miễn phí vận chuyển đang được áp dụng.':'Phí vận chuyển tạm tính: '+(data.shipping_formatted||formatVnd(shipping));quoteBox.append(text);}}
      catch(error){if(quoteBox)quoteBox.textContent=error.message;shipping=0;if(shippingNode)shippingNode.textContent='Chưa tính được';if(totalNode)totalNode.textContent=formatVnd(Math.max(0,subtotal-discount));}
    };
    provinceSelect?.addEventListener('change',async()=>{try{const code=provinceSelect.selectedOptions[0]?.dataset.code||'';await loadDistricts(code);await updateShipping();}catch(error){if(quoteBox)quoteBox.textContent=error.message;}});
    districtSelect?.addEventListener('change',async()=>{try{const code=districtSelect.selectedOptions[0]?.dataset.code||'';await loadWards(code);}catch(error){if(quoteBox)quoteBox.textContent=error.message;}});
    document.querySelectorAll('.payment-choice input').forEach(radio=>radio.addEventListener('change',()=>document.querySelectorAll('.payment-choice').forEach(label=>label.classList.toggle('selected',label.querySelector('input')?.checked))));
    document.getElementById('checkout-form')?.addEventListener('submit',event=>{const form=event.currentTarget;if(!form.checkValidity()){event.preventDefault();event.stopPropagation();form.classList.add('was-validated');return;}const button=document.getElementById('place-order-button');if(button){button.disabled=true;button.innerHTML='Đang tạo đơn hàng…';}});
    (async()=>{try{placeholder(provinceSelect,'Đang tải tỉnh/thành…');const response=await fetch(`${api}/p/`,{headers:{Accept:'application/json'}});if(!response.ok)throw new Error('Không tải được danh sách tỉnh/thành.');const provinces=await readJson(response);const selectedProvince=provinceSelect.dataset.selected||'';placeholder(provinceSelect,'Chọn tỉnh/thành',false);(provinces||[]).forEach(province=>provinceSelect.add(makeOption(province.name,province.code)));if(selectedProvince){provinceSelect.value=selectedProvince;const code=provinceSelect.selectedOptions[0]?.dataset.code||'';if(code)await loadDistricts(code,districtSelect.dataset.selected||'',wardSelect.dataset.selected||'');}else{placeholder(districtSelect,'Chọn tỉnh/thành trước');placeholder(wardSelect,'Chọn quận/huyện trước');}await updateShipping();}
      catch(error){placeholder(provinceSelect,'Không tải được tỉnh/thành');if(quoteBox)quoteBox.textContent=error.message;showToast(error.message,true);}
    })();
  }
});

/* HƯƠNG Luxury UI interactions: accessible toast, mobile filter sheet and form feedback. */
(function(){
  'use strict';
  const ready=()=>{
    const toast=(message,kind='success')=>{
      let node=document.querySelector('.h-toast');
      if(!node){node=document.createElement('div');node.className='h-toast';node.setAttribute('role','status');node.setAttribute('aria-live','polite');document.body.append(node);}
      node.dataset.kind=kind;node.textContent=String(message||'');node.classList.add('is-visible');
      clearTimeout(node.__hideTimer);node.__hideTimer=setTimeout(()=>node.classList.remove('is-visible'),3200);
    };
    window.huongToast=toast;

    // Inline feedback on forms, without replacing server-side validation.
    document.querySelectorAll('form').forEach(form=>{
      const controls=[...form.querySelectorAll('input,select,textarea')].filter(el=>!['hidden','submit','button','checkbox','radio','file'].includes(el.type));
      controls.forEach(control=>{
        const update=()=>{
          let feedback=control.parentElement?.querySelector(':scope > .field-feedback');
          if(!control.value.trim() && !control.required){control.classList.remove('is-valid','is-invalid');if(feedback)feedback.remove();return;}
          if(control.checkValidity()){
            control.classList.remove('is-invalid');control.classList.add('is-valid');
            if(feedback){feedback.className='field-feedback is-success';feedback.textContent='Thông tin hợp lệ.';}
          }else{
            control.classList.remove('is-valid');control.classList.add('is-invalid');
            if(!feedback){feedback=document.createElement('small');feedback.className='field-feedback is-error';feedback.setAttribute('aria-live','polite');control.insertAdjacentElement('afterend',feedback);}
            feedback.className='field-feedback is-error';feedback.textContent=control.validationMessage||'Vui lòng kiểm tra thông tin.';
          }
        };
        control.addEventListener('blur',update);control.addEventListener('input',()=>{if(control.classList.contains('is-invalid')||control.classList.contains('is-valid'))update();});
      });
      form.addEventListener('submit',()=>{if(!form.checkValidity()){form.classList.add('was-validated');controls.forEach(control=>{if(!control.checkValidity())control.dispatchEvent(new Event('blur'));});}});
    });

    // Mobile product filter bottom sheet.
    const filter=document.querySelector('.filter-panel');
    if(filter){
      filter.classList.add('h-filter-sheet');
      const toggle=document.createElement('button');toggle.type='button';toggle.className='h-filter-open';toggle.innerHTML='<i class="bi bi-sliders" aria-hidden="true"></i><span>Lọc sản phẩm</span>';toggle.setAttribute('aria-controls','product-filters');toggle.setAttribute('aria-expanded','false');
      filter.id=filter.id||'product-filters';filter.parentElement.insertBefore(toggle,filter);
      const backdrop=document.createElement('div');backdrop.className='h-filter-backdrop';backdrop.setAttribute('aria-hidden','true');document.body.append(backdrop);
      const close=()=>{filter.classList.remove('is-open');backdrop.classList.remove('is-visible');toggle.setAttribute('aria-expanded','false');document.body.style.overflow='';toggle.focus({preventScroll:true});};
      const open=()=>{filter.classList.add('is-open');backdrop.classList.add('is-visible');toggle.setAttribute('aria-expanded','true');document.body.style.overflow='hidden';filter.querySelector('input,select,button')?.focus({preventScroll:true});};
      toggle.addEventListener('click',open);backdrop.addEventListener('click',close);filter.addEventListener('keydown',event=>{if(event.key==='Escape'&&filter.classList.contains('is-open'))close();});
      const mq=window.matchMedia('(min-width: 768px)');const sync=()=>{if(mq.matches){filter.classList.remove('is-open');backdrop.classList.remove('is-visible');document.body.style.overflow='';toggle.setAttribute('aria-expanded','false');}};mq.addEventListener?.('change',sync);
    }

    // Loading feedback for filter navigation; respects native form submission.
    const grid=document.querySelector('.product-grid');
    document.querySelector('#product-filters')?.addEventListener('submit',()=>{grid?.classList.add('is-loading');grid?.querySelectorAll('.product-card').forEach(card=>card.setAttribute('aria-busy','true'));});

    // Mark the active mobile destination.
    const path=location.pathname.replace(/\/$/,'')||'/';
    document.querySelectorAll('.h-mobile-bottom-nav a').forEach(link=>{
      const target=new URL(link.href,location.origin).pathname.replace(/\/$/,'')||'/';
      if(target===path || (target!=='/'&&path.startsWith(target+'/'))){link.setAttribute('aria-current','page');}
    });
  };
  if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',ready,{once:true});else ready();
})();

/* Conversion helpers: daily offer clock, free-shipping progress, exit-intent and opt-in A/B events. */
(function(){
  'use strict';
  const ready=()=>{
    const countdown=document.querySelector('[data-promo-countdown]');
    if(countdown){const tick=()=>{const now=new Date(),end=new Date(now);end.setHours(24,0,0,0);let seconds=Math.max(0,Math.floor((end-now)/1000));const h=Math.floor(seconds/3600);seconds%=3600;const m=Math.floor(seconds/60);const s=seconds%60;const put=(key,val)=>{const el=countdown.querySelector(`[data-countdown-${key}]`);if(el)el.textContent=String(val).padStart(2,'0');};put('hours',h);put('minutes',m);put('seconds',s);};tick();window.setInterval(tick,1000);}
    const free=document.querySelector('[data-freeship-threshold]');if(free){const threshold=Number(free.dataset.freeshipThreshold)||500000;const update=()=>{const subtotal=Number(document.querySelector('#cart-subtotal')?.dataset.value||free.dataset.cartSubtotal||0);const left=Math.max(0,threshold-subtotal);const percent=Math.min(100,Math.round(subtotal/threshold*100));const copy=free.querySelector('[data-freeship-copy]'),bar=free.querySelector('[data-freeship-bar]'),progress=free.querySelector('[role="progressbar"]');if(copy)copy.textContent=left>0?`Thêm ${new Intl.NumberFormat('vi-VN').format(left)}đ để đủ điều kiện freeship`:'Bạn đã đạt ngưỡng freeship';if(bar)bar.style.width=percent+'%';if(progress)progress.setAttribute('aria-valuenow',String(percent));};update();document.addEventListener('cart:updated',update);}
    const modal=document.querySelector('[data-exit-modal]'),backdrop=document.querySelector('[data-exit-backdrop]');if(modal&&backdrop){const key='huong_exit_offer_seen_until';const seen=()=>{try{return Number(localStorage.getItem(key)||0)>Date.now();}catch(_){return true;}};const mark=()=>{try{localStorage.setItem(key,String(Date.now()+7*24*60*60*1000));}catch(_){}};let opened=false;const close=()=>{modal.hidden=true;backdrop.hidden=true;document.body.style.overflow='';mark();};const open=()=>{if(opened||seen())return;opened=true;modal.hidden=false;backdrop.hidden=false;document.body.style.overflow='hidden';modal.querySelector('input')?.focus();};document.addEventListener('mouseout',e=>{if(e.clientY<=0&&!e.relatedTarget&&!e.toElement)open();});modal.querySelector('[data-exit-close]')?.addEventListener('click',close);backdrop.addEventListener('click',close);document.addEventListener('keydown',e=>{if(e.key==='Escape'&&!modal.hidden)close();});modal.querySelector('form')?.addEventListener('submit',()=>mark());}
    const ab=document.querySelector('[data-ab-test]');if(ab){let variant='A';try{variant=localStorage.getItem('huong_ab_variant')||((Math.random()<.5)?'A':'B');localStorage.setItem('huong_ab_variant',variant);}catch(_){}if(variant==='B'){const orderButton=document.querySelector('#place-order-button');if(orderButton)orderButton.childNodes[0].textContent='Hoàn tất đặt hàng ';}const endpoint=ab.dataset.endpoint,csrf=ab.dataset.csrf;const send=(event)=>{const body=new URLSearchParams({_token:csrf,event,variant,path:location.pathname});fetch(endpoint,{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded','X-CSRF-Token':csrf},body:body.toString(),keepalive:true}).catch(()=>{});};send('variant_assigned');if(document.querySelector('.product-detail'))send('view_product');document.querySelectorAll('form[action*="thanh-toan"]').forEach(form=>form.addEventListener('submit',()=>send('begin_checkout')));document.querySelectorAll('[data-add-to-cart],#add-cart-form,.add-to-cart-form').forEach(el=>el.addEventListener('submit',()=>send('add_to_cart')));if(location.pathname.includes('dat-hang-thanh-cong'))send('purchase');}
  };if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',ready,{once:true});else ready();
})();
