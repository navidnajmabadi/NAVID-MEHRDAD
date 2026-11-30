import SwiftUI
import Combine

/// Paw prints that appear one after another: SIPAW's loading sign (still when Reduce Motion is on).
struct PawTrail: View {
    var size: CGFloat = 150
    @State private var phase = 3
    @Environment(\.accessibilityReduceMotion) private var reduce
    private let steps: [(CGFloat, CGFloat, Double)] = [(0.12, 0.82, -30), (0.29, 0.65, -20), (0.44, 0.75, -5), (0.6, 0.53, 10), (0.75, 0.62, 20), (0.89, 0.35, 30)]
    private let tick = Timer.publish(every: 0.3, on: .main, in: .common).autoconnect()

    var body: some View {
        ZStack {
            ForEach(steps.indices, id: \.self) { i in
                PawPrint()
                    .fill(Color(hex: 0xC8763A))
                    .frame(width: size * 0.14, height: size * 0.14)
                    .rotationEffect(.degrees(steps[i].2))
                    .position(x: size * steps[i].0, y: size * 0.65 * steps[i].1)
                    .opacity(reduce || visible(i) ? 1 : 0)
                    .scaleEffect(reduce || visible(i) ? 1 : 0.6)
                    .animation(.easeOut(duration: 0.25), value: phase)
            }
        }
        .frame(width: size, height: size * 0.65)
        .onReceive(tick) { _ in if !reduce { phase = (phase + 1) % 10 } }
        .accessibilityLabel("Loading")
    }

    private func visible(_ i: Int) -> Bool { phase > i && phase <= i + 4 }
}

struct PawPrint: Shape {
    func path(in r: CGRect) -> Path {
        var p = Path()
        let w = r.width, h = r.height
        p.addEllipse(in: CGRect(x: r.minX + w * 0.22, y: r.minY + h * 0.45, width: w * 0.56, height: h * 0.48))
        for (x, y) in [(0.02, 0.28), (0.24, 0.04), (0.52, 0.04), (0.74, 0.28)] {
            p.addEllipse(in: CGRect(x: r.minX + w * x, y: r.minY + h * y, width: w * 0.24, height: h * 0.28))
        }
        return p
    }
}

/// A full-screen "SIPO is fetching it" with walking paws.
struct PawLoading: View {
    var text = "SIPO is fetching it…"
    var body: some View {
        VStack(spacing: 10) {
            PawTrail()
            Text(text).font(.subheadline.weight(.bold)).foregroundStyle(Theme.sub)
        }
        .frame(maxWidth: .infinity, maxHeight: .infinity)
        .background(Theme.bg.opacity(0.92))
    }
}

/// SIPO dressed for a part of SIPAW (full body), from the asset catalog.
enum SipoRole: String {
    case plain = "RolePlain", home = "RoleHome", doctor = "RoleDoctor", police = "RolePolice"
    case accountant = "RoleAccountant", coin = "RoleCoin", helmet = "RoleHelmet", waiter = "RoleWaiter"
}

struct RoleIcon: View {
    let role: SipoRole
    var size: CGFloat = 44
    var body: some View {
        Image(role.rawValue).resizable().scaledToFit().frame(width: size, height: size).accessibilityHidden(true)
    }
}
