fetch('http://localhost:8001/api/debug-services2', { headers: { 'Accept': 'application/json' } })
  .then(async res => {
    console.log(res.status, res.statusText);
    console.log(await res.text());
  })
  .catch(err => console.error(err));

