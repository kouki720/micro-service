require('dotenv').config();
const express = require('express');
const axios = require('axios');
const os = require('os');
const { initDB } = require('./config/db');

const productRoutes = require('./routes/products.routes');
const productTypeRoutes = require('./routes/productTypes.routes');
const productLocationRoutes = require('./routes/productLocations.routes');
const historiqueRoutes = require('./routes/historique.routes');

const app = express();
app.use(express.json());

// ================= ROUTES =================
app.use('/api/products', productRoutes);
app.use('/api/product-types', productTypeRoutes);
app.use('/api/product-locations', productLocationRoutes);
app.use('/api/historique', historiqueRoutes);

// ================= ERRORS =================
app.use((req, res) => {
  res.status(404).json({ error: 'Route non trouvée' });
});

app.use((err, req, res, next) => {
  console.error('Erreur serveur:', err);
  res.status(500).json({ error: 'Erreur interne du serveur' });
});

// ================= EUREKA CONFIG (DOCKER) =================
const EUREKA_URL = process.env.EUREKA_URL || "http://eureka-server:8761/eureka";
const SERVICE_NAME = "MICROSERVICE-PRODUCT";
const HOSTNAME = process.env.HOSTNAME || "microservice-products";

// -------- Register Service --------
async function registerWithEureka(port) {
  const instanceId = `${SERVICE_NAME}:${HOSTNAME}:${port}`;

  const data = {
    instance: {
      instanceId: instanceId,
      hostName: HOSTNAME,
      app: SERVICE_NAME,
      ipAddr: HOSTNAME,
      status: "UP",
      port: {
        "$": port,
        "@enabled": true
      },
      vipAddress: SERVICE_NAME,
      dataCenterInfo: {
        "@class": "com.netflix.appinfo.InstanceInfo$DefaultDataCenterInfo",
        name: "MyOwn"
      }
    }
  };

  try {
    await axios.post(
      `${EUREKA_URL}/apps/${SERVICE_NAME}`,
      data,
      { headers: { "Content-Type": "application/json" } }
    );
    console.log("✅ MICROSERVICE-PRODUCT enregistré dans Eureka");
  } catch (error) {
    console.error("❌ Erreur enregistrement Eureka:", error.response?.data || error.message);
  }
}

// -------- Heartbeat --------
async function sendHeartbeat(port) {
  const instanceId = `${SERVICE_NAME}:${HOSTNAME}:${port}`;

  try {
    await axios.put(
      `${EUREKA_URL}/apps/${SERVICE_NAME}/${instanceId}`
    );
    console.log("💓 Heartbeat Eureka envoyé");
  } catch (error) {
    console.error("❌ Heartbeat Eureka échoué:", error.message);
  }
}

// ================= START SERVER =================
initDB()
  .then(() => {
    const PORT = process.env.PORT || 3000;

    app.listen(PORT, async () => {
      console.log(`🟢 MICROSERVICE-PRODUCT running on port ${PORT}`);

      // Register to Eureka
      await registerWithEureka(PORT);

      // Heartbeat every 30s
      setInterval(() => sendHeartbeat(PORT), 30000);
    });
  })
  .catch(err => {
    console.error('❌ Erreur démarrage DB:', err);
    process.exit(1);
  });
