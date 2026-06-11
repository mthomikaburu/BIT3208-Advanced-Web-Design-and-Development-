async function loadSettings() {
       try {
          const settings = await api.getSettings();
          const logoFilename = settings.logo_filename || settings.logoFilename || 'assets/logo.jpg';
          localStorage.setItem('elitewash_settings', JSON.stringify({
             companyName: settings.company_name || settings.companyName,
             companySlogan: settings.company_slogan || settings.companySlogan,
             logoFilename: logoFilename
          }));
          document.getElementById('company-name').textContent = settings.companyName || settings.company_name;
          document.getElementById('company-slogan').textContent = settings.companySlogan || settings.company_slogan;
          const logoImg = document.getElementById('logo-img');
          if (logoImg) logoImg.src = logoFilename;
       } catch (error) {
          console.error('Failed to load settings:', error);
          const saved = localStorage.getItem('elitewash_settings');
          if (saved) {
             const settings = JSON.parse(saved);
             document.getElementById('company-name').textContent = settings.companyName || 'Elitewash';
             document.getElementById('company-slogan').textContent = settings.companySlogan || 'Premium Car Care';
             const logoImg = document.getElementById('logo-img');
             if (logoImg) logoImg.src = settings.logoFilename || 'assets/logo.jpg';
          }
       }
    }

let services = [
   { id: 1, name: 'Interior Vacuum', price: 800 },
   { id: 2, name: 'Odor Removal', price: 1000 },
   { id: 3, name: 'Headlight Restoration', price: 1200 },
   { id: 4, name: 'Basic Wash', price: 1300 },
   { id: 5, name: 'Underbody Wash', price: 1800 },
   { id: 6, name: 'Engine Cleaning', price: 2000 },
   { id: 7, name: 'Wax & Polish', price: 2500 },
   { id: 8, name: 'Detailing', price: 3250 },
   { id: 9, name: 'Full Service', price: 5200 }
];

async function loadServices() {
       let fetched = false;
       try {
          const apiServices = await api.getServices();
          console.log('[loadServices] API response:', apiServices);
          if (apiServices && apiServices.length > 0) {
              services = apiServices;
              fetched = true;
              localStorage.setItem('elitewash_services', JSON.stringify(services));
          }
       } catch (error) {
          console.error('API failed, using defaults:', error);
       }
       if (!fetched) {
          console.log('[loadServices] Using default services');
          if (!localStorage.getItem('elitewash_services')) {
             localStorage.setItem('elitewash_services', JSON.stringify(services));
          }
       }
       services.sort((a, b) => a.price - b.price);
       renderServices(services);
    }

function renderServices(servicesList) {
    const container = document.getElementById('services');
    console.log('[renderServices] container:', container, 'servicesList:', servicesList);
    if (container) {
       container.innerHTML = servicesList.map(service => `
          <div class="service-card" data-service="${generateServiceSlug(service.name)}" onclick="scrollToForm()">
             <h3>${service.name}</h3>
             <p>KES ${service.price.toLocaleString()}</p>
          </div>
       `).join('');
    }

   const serviceSelect = document.getElementById('service');
   if (serviceSelect) {
      serviceSelect.innerHTML = '<option value="" disabled selected>Choose a Service</option>' +
         servicesList.map(service => `
            <option value="${generateServiceSlug(service.name)}">${service.name} - KES ${service.price.toLocaleString()}</option>
         `).join('');
   }
}

function scrollToForm() {
   document.getElementById("form").scrollIntoView({ behavior: "smooth" });
}

function generateServiceSlug(name) {
    return name.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/(^-|-$)/g, '');
}

function seedDefaultServices() {
   if (!localStorage.getItem('elitewash_services')) {
      localStorage.setItem('elitewash_services', JSON.stringify(services));
   }
   if (!localStorage.getItem('elitewash_bookings')) {
      localStorage.setItem('elitewash_bookings', JSON.stringify([]));
   }
   if (!localStorage.getItem('elitewash_settings')) {
      localStorage.setItem('elitewash_settings', JSON.stringify({
         companyName: 'Elitewash',
         companySlogan: 'Premium Car Care',
         logoFilename: 'assets/logo.jpg'
      }));
   }
}

document.addEventListener('DOMContentLoaded', function() {
   seedDefaultServices();
   loadSettings();
   loadServices();

   const canvas = document.getElementById('bubbles-canvas');
   const ctx = canvas.getContext('2d');
   let ripples = [];
   let bubbles = [];

   function resize() {
      canvas.width = window.innerWidth;
      canvas.height = window.innerHeight;
   }

   window.addEventListener('resize', resize);
   resize();

   for (let i = 0; i < 100; i++) {
      bubbles.push({
         x: Math.random() * canvas.width,
         y: Math.random() * canvas.height,
         vx: (Math.random() - 0.5) * 2,
         vy: (Math.random() - 0.5) * 2,
         radius: Math.random() * 30 + 20,
         shine: Math.random() * 0.7 + 0.3
      });
   }

   function createRipple(x, y) {
      ripples.push({
         x: x,
         y: y,
         radius: 0,
         maxRadius: Math.random() * 150 + 80,
         speed: Math.random() * 3 + 1,
         alpha: 0.8,
         thickness: Math.random() * 8 + 4
      });
   }

   canvas.addEventListener('mousemove', function(e) {
      createRipple(e.clientX, e.clientY);
   });

   canvas.addEventListener('touchmove', function(e) {
      for (let touch of e.touches) {
         createRipple(touch.clientX, touch.clientY);
      }
   });

function animate() {
    ctx.clearRect(0, 0, canvas.width, canvas.height);

      for (let bubble of bubbles) {
         bubble.x += bubble.vx;
         bubble.y += bubble.vy;
         
         if (bubble.x < -50 || bubble.x > canvas.width + 50) {
            bubble.vx *= -1;
         }
         if (bubble.y < -50 || bubble.y > canvas.height + 50) {
            bubble.vy *= -1;
         }

         const r = bubble.radius;

         const grad = ctx.createRadialGradient(bubble.x - r*0.3, bubble.y - r*0.3, 0, bubble.x, bubble.y, r);
         grad.addColorStop(0, `rgba(255, 255, 255, ${bubble.shine * 0.9})`);
         grad.addColorStop(0.3, `rgba(220, 240, 255, ${bubble.shine * 0.6})`);
         grad.addColorStop(0.7, `rgba(200, 230, 255, ${bubble.shine * 0.3})`);
         grad.addColorStop(1, `rgba(180, 220, 255, 0)`);

         ctx.beginPath();
         ctx.arc(bubble.x, bubble.y, r, 0, Math.PI * 2);
         ctx.fillStyle = grad;
         ctx.fill();
      }

      for (let i = ripples.length - 1; i >= 0; i--) {
         const r = ripples[i];
         r.radius += r.speed;
         r.alpha = 0.8 - (r.radius / r.maxRadius) * 0.8;

         if (r.radius > r.maxRadius) {
            ripples.splice(i, 1);
            continue;
         }

         const grad = ctx.createRadialGradient(r.x - r.radius*0.2, r.y - r.radius*0.2, r.radius * 0.3, r.x, r.y, r.radius);
         grad.addColorStop(0, `rgba(255, 255, 255, ${r.alpha * 0.5})`);
         grad.addColorStop(0.4, `rgba(220, 240, 255, ${r.alpha * 0.35})`);
         grad.addColorStop(0.7, `rgba(200, 230, 255, ${r.alpha * 0.15})`);
         grad.addColorStop(1, `rgba(180, 220, 255, 0)`);

         ctx.beginPath();
         ctx.arc(r.x, r.y, r.radius, 0, Math.PI * 2);
         ctx.fillStyle = grad;
         ctx.fill();

         ctx.beginPath();
         ctx.arc(r.x, r.y, r.radius, 0, Math.PI * 2);
         ctx.strokeStyle = `rgba(255, 255, 255, ${r.alpha * 0.4})`;
         ctx.lineWidth = r.thickness * (1 - r.radius / r.maxRadius);
         ctx.stroke();
      }

      requestAnimationFrame(animate);
   }

   animate();

    const form = document.getElementById('booking-form');
    if (form) {
       form.addEventListener('submit', async function(e) {
         e.preventDefault();

          const name = document.getElementById('name').value.trim();
          const brand = document.getElementById('brand').value;
          const car = document.getElementById('car').value;
          const plate = document.getElementById('plate').value;
          const serviceSlug = document.getElementById('service').value;

          if (!/^[A-Z][a-zA-Z]*$/.test(name)) {
             alert('Owner name must start with a capital letter and contain only letters (no numbers or symbols).');
             return;
          }

          if (!name || !brand || !car || !plate || !serviceSlug) {
             alert('Please fill in all fields');
             return;
          }

         const serviceName = services.find(s => generateServiceSlug(s.name) === serviceSlug)?.name || serviceSlug;

           try {
              const result = await api.createBooking({
                 ownerName: name,
                 carBrand: brand,
                 carModel: car,
                 plateNumber: plate,
                 serviceSlug: serviceSlug
              });
              console.log('[Booking] Response:', result);

             if (result.success) {
                alert('Booking successful! Your booking number is: ' + result.id);
                form.reset();
                loadServices();
             } else {
                alert('Booking failed: ' + (result.error || 'Unknown error'));
             }
         } catch (error) {
            alert('Booking failed: ' + error.message);
         }
      });
   }
});
