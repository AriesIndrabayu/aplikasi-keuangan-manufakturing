

Request diterima
      │
      ▼
Authentication valid?
      │
   ┌──┴──┐
  Tidak  Ya
   │      │
  401    ▼
       Authorization valid?
           │
        ┌──┴──┐
       Tidak  Ya
        │      │
       403    ▼
           Route/method valid?
               │
            ┌──┴──┐
           Tidak  Ya
            │      │
           405    ▼
              Resource exists?
                  │
               ┌──┴──┐
              Tidak  Ya
               │      │
              404    ▼
                  Request valid?
                      │
                   ┌──┴──┐
                  Tidak  Ya
                   │      │
                  422    ▼
                     State conflict?
                         │
                      ┌──┴──┐
                     Ya    Tidak
                      │      │
                     409    2xx



