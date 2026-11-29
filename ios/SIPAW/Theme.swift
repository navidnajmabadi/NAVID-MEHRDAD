import SwiftUI

/// The website's "Friendly" look (assets/css/skins.css), so the native screens match the web pages in the app.
enum Theme {
    static let bg = Color(hex: 0xFFF8EF)
    static let panel = Color.white
    static let raised = Color(hex: 0xFFEFD9)
    static let line = Color(hex: 0xF3DFC6)
    static let edge = Color(hex: 0xE2C29B)
    static let text = Color(hex: 0x2B1D12)
    static let sub = Color(hex: 0x7A5B43)
    static let blue = Color(hex: 0x2E6AFF)
}

extension Color {
    init(hex: UInt32) {
        self.init(.sRGB, red: Double((hex >> 16) & 0xFF) / 255, green: Double((hex >> 8) & 0xFF) / 255, blue: Double(hex & 0xFF) / 255, opacity: 1)
    }
}

/// The SI PAW wordmark (same artwork as the website).
struct Wordmark: View {
    var width: CGFloat = 150
    var body: some View {
        Image("Wordmark").resizable().scaledToFit().frame(width: width).accessibilityLabel("SI PAW")
    }
}

/// A rounded text field box like the website's.
struct FieldBox: ViewModifier {
    func body(content: Content) -> some View {
        content
            .padding(.horizontal, 16).padding(.vertical, 14)
            .background(Theme.panel, in: RoundedRectangle(cornerRadius: 18))
            .overlay(RoundedRectangle(cornerRadius: 18).stroke(Theme.edge, lineWidth: 1))
    }
}

extension View {
    func fieldBox() -> some View { modifier(FieldBox()) }
}
