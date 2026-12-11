package com.example.custodia_app.screens

import androidx.compose.foundation.layout.*
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.verticalScroll
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import androidx.navigation.NavController
import com.example.custodia_app.network.ArmaCargo
import com.example.custodia_app.network.PatrullaRecibida
import com.example.custodia_app.network.RetrofitClient

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun MenuScreen(navController: NavController) {
    val context = LocalContext.current
    val prefs = context.getSharedPreferences("CustodiaPrefs", 0)
    val nombreOperador = prefs.getString("usuarioLogueado", "Operador") ?: "Operador"
    val usuarioId = prefs.getInt("usuarioId", 0)

    var patrulla by remember { mutableStateOf<PatrullaRecibida?>(null) }
    var armas by remember { mutableStateOf<List<ArmaCargo>>(emptyList()) }
    var cargandoCargo by remember { mutableStateOf(false) }

    LaunchedEffect(usuarioId) {
        if (usuarioId > 0) {
            cargandoCargo = true
            try {
                val res = RetrofitClient.instance.miCargo(usuarioId)
                if (res.status == "success") {
                    patrulla = res.patrulla
                    armas = res.armas.orEmpty()
                }
            } catch (_: Exception) {
            } finally {
                cargandoCargo = false
            }
        }
    }

    Scaffold(
        topBar = {
            TopAppBar(
                title = { Text("Panel Táctico", color = Color.White, fontWeight = FontWeight.Bold) },
                colors = TopAppBarDefaults.topAppBarColors(containerColor = Color(0xFF3B5998))
            )
        },
        containerColor = Color(0xFFF8F9FA)
    ) { paddingValues ->
        Column(
            modifier = Modifier
                .fillMaxSize()
                .padding(paddingValues)
                .verticalScroll(rememberScrollState())
                .padding(16.dp),
            horizontalAlignment = Alignment.CenterHorizontally
        ) {
            Text(
                text = "Operador: $nombreOperador",
                fontWeight = FontWeight.ExtraBold,
                fontSize = 20.sp,
                color = Color(0xFF2C3E50)
            )

            Spacer(modifier = Modifier.height(16.dp))

            // Tarjeta superior de Cargo Actual (Patrulla + Armamento)
            Card(
                modifier = Modifier.fillMaxWidth(0.92f),
                colors = CardDefaults.cardColors(containerColor = Color.White),
                elevation = CardDefaults.cardElevation(defaultElevation = 3.dp)
            ) {
                Column(modifier = Modifier.padding(16.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
                    Text("MI CARGO ACTUAL", fontWeight = FontWeight.Bold, fontSize = 12.sp, color = Color(0xFF3B5998))
                    if (cargandoCargo) {
                        Text("Consultando asignaciones...", fontSize = 14.sp, color = Color.Gray)
                    } else {
                        val textoPatrulla = if (patrulla != null) {
                            "Disco ${patrulla?.disco ?: "S/N"} · Placa ${patrulla?.placa ?: "S/N"}"
                        } else {
                            "Sin patrulla a cargo"
                        }
                        Text("🚓 Patrulla: $textoPatrulla", fontSize = 14.sp, fontWeight = FontWeight.SemiBold, color = Color(0xFF1E293B))

                        if (armas.isEmpty()) {
                            Text("🔫 Arma: Sin arma asignada", fontSize = 14.sp, color = Color.Gray)
                        } else {
                            armas.forEach { arma ->
                                Text(
                                    "🔫 ${arma.tipoArma ?: "Arma"} ${arma.marca ?: ""} · Serie ${arma.serie ?: "S/N"}",
                                    fontSize = 14.sp,
                                    fontWeight = FontWeight.SemiBold,
                                    color = Color(0xFF1E293B)
                                )
                            }
                        }
                    }
                }
            }

            Spacer(modifier = Modifier.height(28.dp))

            Button(
                onClick = { navController.navigate("patrullas") },
                colors = ButtonDefaults.buttonColors(containerColor = Color(0xFF4A6595)),
                modifier = Modifier.fillMaxWidth(0.85f).height(60.dp),
                shape = MaterialTheme.shapes.medium
            ) {
                Text("1. CONTROL DE PATRULLAS", color = Color.White, fontWeight = FontWeight.Bold)
            }

            Spacer(modifier = Modifier.height(16.dp))

            Button(
                onClick = { navController.navigate("reporte") },
                colors = ButtonDefaults.buttonColors(containerColor = Color(0xFF7D5A7A)),
                modifier = Modifier.fillMaxWidth(0.85f).height(60.dp),
                shape = MaterialTheme.shapes.medium
            ) {
                Text("2. CUSTODIA EN RUTA", color = Color.White, fontWeight = FontWeight.Bold)
            }

            Spacer(modifier = Modifier.height(16.dp))

            Button(
                onClick = { navController.navigate("movimientos") },
                colors = ButtonDefaults.buttonColors(containerColor = Color(0xFF2C3E50)),
                modifier = Modifier.fillMaxWidth(0.85f).height(60.dp),
                shape = MaterialTheme.shapes.medium
            ) {
                Text("3. MOVIMIENTO INTERNO", color = Color.White, fontWeight = FontWeight.Bold)
            }

            Spacer(modifier = Modifier.height(24.dp))

            OutlinedButton(
                onClick = { navController.navigate("login") { popUpTo(0) } },
                modifier = Modifier.fillMaxWidth(0.85f).height(50.dp),
                shape = MaterialTheme.shapes.medium
            ) {
                Text("CERRAR SESIÓN", color = Color.Gray, fontWeight = FontWeight.Bold)
            }
        }
    }
}
