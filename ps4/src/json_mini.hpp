#pragma once

#include <cctype>
#include <cstdint>
#include <cstdlib>
#include <string>
#include <unordered_map>
#include <utility>
#include <vector>

namespace phjson {

struct Value {
    enum Type { Null, Bool, Number, String, Array, Object };

    Type type = Null;
    bool bval = false;
    double nval = 0.0;
    std::string sval;
    std::vector<Value> aval;
    std::unordered_map<std::string, Value> oval;

    bool isNull() const { return type == Null; }
    bool isBool() const { return type == Bool; }
    bool isNumber() const { return type == Number; }
    bool isString() const { return type == String; }
    bool isArray() const { return type == Array; }
    bool isObject() const { return type == Object; }

    std::string asString(const std::string& def = "") const {
        if (type == String) return sval;
        if (type == Number) {
            long long iv = static_cast<long long>(nval);
            if (static_cast<double>(iv) == nval) return std::to_string(iv);
            return std::to_string(nval);
        }
        if (type == Bool) return bval ? "true" : "false";
        return def;
    }

    double asNumber(double def = 0.0) const {
        if (type == Number) return nval;
        if (type == String && !sval.empty()) {
            char* end = nullptr;
            double v = std::strtod(sval.c_str(), &end);
            if (end && end != sval.c_str()) return v;
        }
        if (type == Bool) return bval ? 1.0 : 0.0;
        return def;
    }

    int asInt(int def = 0) const {
        return static_cast<int>(asNumber(static_cast<double>(def)));
    }

    bool asBool(bool def = false) const {
        if (type == Bool) return bval;
        if (type == Number) return nval != 0.0;
        if (type == String) return sval == "true" || sval == "1";
        return def;
    }

    const Value* get(const std::string& key) const {
        if (type != Object) return nullptr;
        auto it = oval.find(key);
        if (it == oval.end()) return nullptr;
        return &it->second;
    }

    std::string getString(const std::string& key, const std::string& def = "") const {
        const Value* v = get(key);
        return v ? v->asString(def) : def;
    }

    double getNumber(const std::string& key, double def = 0.0) const {
        const Value* v = get(key);
        return v ? v->asNumber(def) : def;
    }

    int getInt(const std::string& key, int def = 0) const {
        const Value* v = get(key);
        return v ? v->asInt(def) : def;
    }

    bool getBool(const std::string& key, bool def = false) const {
        const Value* v = get(key);
        return v ? v->asBool(def) : def;
    }
};

class Parser {
public:
    explicit Parser(const char* src, size_t len) : s_(src), len_(len), pos_(0) {}

    bool parse(Value& out) {
        skipWs();
        // Pula eventual BOM UTF-8 ou lixo antes do JSON
        while (pos_ < len_ && s_[pos_] != '{' && s_[pos_] != '[') {
            if (s_[pos_] == 't' || s_[pos_] == 'f' || s_[pos_] == 'n' || s_[pos_] == '"' || s_[pos_] == '-' || std::isdigit(static_cast<unsigned char>(s_[pos_]))) {
                break;
            }
            pos_++;
        }
        return parseValue(out, 0);
    }

private:
    const char* s_;
    size_t len_;
    size_t pos_;

    void skipWs() {
        while (pos_ < len_) {
            unsigned char c = static_cast<unsigned char>(s_[pos_]);
            if (c == ' ' || c == '\t' || c == '\r' || c == '\n') {
                pos_++;
            } else {
                break;
            }
        }
    }

    static void appendUtf8(std::string& out, uint32_t cp) {
        if (cp <= 0x7F) {
            out.push_back(static_cast<char>(cp));
        } else if (cp <= 0x7FF) {
            out.push_back(static_cast<char>(0xC0 | ((cp >> 6) & 0x1F)));
            out.push_back(static_cast<char>(0x80 | (cp & 0x3F)));
        } else if (cp <= 0xFFFF) {
            out.push_back(static_cast<char>(0xE0 | ((cp >> 12) & 0x0F)));
            out.push_back(static_cast<char>(0x80 | ((cp >> 6) & 0x3F)));
            out.push_back(static_cast<char>(0x80 | (cp & 0x3F)));
        } else if (cp <= 0x10FFFF) {
            out.push_back(static_cast<char>(0xF0 | ((cp >> 18) & 0x07)));
            out.push_back(static_cast<char>(0x80 | ((cp >> 12) & 0x3F)));
            out.push_back(static_cast<char>(0x80 | ((cp >> 6) & 0x3F)));
            out.push_back(static_cast<char>(0x80 | (cp & 0x3F)));
        }
    }

    bool parseHex4(uint32_t& out) {
        if (pos_ + 4 > len_) return false;
        uint32_t v = 0;
        for (int i = 0; i < 4; ++i) {
            char c = s_[pos_++];
            v <<= 4;
            if (c >= '0' && c <= '9') v |= static_cast<uint32_t>(c - '0');
            else if (c >= 'a' && c <= 'f') v |= static_cast<uint32_t>(10 + (c - 'a'));
            else if (c >= 'A' && c <= 'F') v |= static_cast<uint32_t>(10 + (c - 'A'));
            else return false;
        }
        out = v;
        return true;
    }

    bool parseString(std::string& out) {
        if (pos_ >= len_ || s_[pos_] != '"') return false;
        pos_++;
        out.clear();
        while (pos_ < len_) {
            char c = s_[pos_++];
            if (c == '"') return true;
            if (c == '\\') {
                if (pos_ >= len_) return false;
                char esc = s_[pos_++];
                switch (esc) {
                    case '"': out.push_back('"'); break;
                    case '\\': out.push_back('\\'); break;
                    case '/': out.push_back('/'); break;
                    case 'b': out.push_back('\b'); break;
                    case 'f': out.push_back('\f'); break;
                    case 'n': out.push_back('\n'); break;
                    case 'r': out.push_back('\r'); break;
                    case 't': out.push_back('\t'); break;
                    case 'u': {
                        uint32_t cp = 0;
                        if (!parseHex4(cp)) return false;
                        if (cp >= 0xD800 && cp <= 0xDBFF && pos_ + 6 <= len_ && s_[pos_] == '\\' && s_[pos_ + 1] == 'u') {
                            pos_ += 2;
                            uint32_t low = 0;
                            if (parseHex4(low) && low >= 0xDC00 && low <= 0xDFFF) {
                                cp = 0x10000 + (((cp - 0xD800) << 10) | (low - 0xDC00));
                            }
                        }
                        appendUtf8(out, cp);
                        break;
                    }
                    default: out.push_back(esc); break;
                }
            } else {
                out.push_back(c);
            }
        }
        return false;
    }

    bool parseValue(Value& out, int depth) {
        if (depth > 48) return false;
        skipWs();
        if (pos_ >= len_) return false;
        char c = s_[pos_];
        if (c == '{') {
            pos_++;
            out.type = Value::Object;
            out.oval.clear();
            skipWs();
            if (pos_ < len_ && s_[pos_] == '}') {
                pos_++;
                return true;
            }
            while (pos_ < len_) {
                skipWs();
                std::string key;
                if (!parseString(key)) return false;
                skipWs();
                if (pos_ >= len_ || s_[pos_] != ':') return false;
                pos_++;
                Value val;
                if (!parseValue(val, depth + 1)) return false;
                out.oval[std::move(key)] = std::move(val);
                skipWs();
                if (pos_ < len_ && s_[pos_] == ',') {
                    pos_++;
                    continue;
                }
                if (pos_ < len_ && s_[pos_] == '}') {
                    pos_++;
                    return true;
                }
                return false;
            }
            return false;
        }
        if (c == '[') {
            pos_++;
            out.type = Value::Array;
            out.aval.clear();
            skipWs();
            if (pos_ < len_ && s_[pos_] == ']') {
                pos_++;
                return true;
            }
            while (pos_ < len_) {
                Value item;
                if (!parseValue(item, depth + 1)) return false;
                out.aval.push_back(std::move(item));
                skipWs();
                if (pos_ < len_ && s_[pos_] == ',') {
                    pos_++;
                    continue;
                }
                if (pos_ < len_ && s_[pos_] == ']') {
                    pos_++;
                    return true;
                }
                return false;
            }
            return false;
        }
        if (c == '"') {
            out.type = Value::String;
            return parseString(out.sval);
        }
        if (c == 't' && pos_ + 4 <= len_ && s_[pos_ + 1] == 'r' && s_[pos_ + 2] == 'u' && s_[pos_ + 3] == 'e') {
            pos_ += 4;
            out.type = Value::Bool;
            out.bval = true;
            return true;
        }
        if (c == 'f' && pos_ + 5 <= len_ && s_[pos_ + 1] == 'a' && s_[pos_ + 2] == 'l' && s_[pos_ + 3] == 's' && s_[pos_ + 4] == 'e') {
            pos_ += 5;
            out.type = Value::Bool;
            out.bval = false;
            return true;
        }
        if (c == 'n' && pos_ + 4 <= len_ && s_[pos_ + 1] == 'u' && s_[pos_ + 2] == 'l' && s_[pos_ + 3] == 'l') {
            pos_ += 4;
            out.type = Value::Null;
            return true;
        }
        if (c == '-' || std::isdigit(static_cast<unsigned char>(c))) {
            size_t start = pos_;
            if (s_[pos_] == '-') pos_++;
            while (pos_ < len_ && std::isdigit(static_cast<unsigned char>(s_[pos_]))) pos_++;
            if (pos_ < len_ && s_[pos_] == '.') {
                pos_++;
                while (pos_ < len_ && std::isdigit(static_cast<unsigned char>(s_[pos_]))) pos_++;
            }
            if (pos_ < len_ && (s_[pos_] == 'e' || s_[pos_] == 'E')) {
                pos_++;
                if (pos_ < len_ && (s_[pos_] == '+' || s_[pos_] == '-')) pos_++;
                while (pos_ < len_ && std::isdigit(static_cast<unsigned char>(s_[pos_]))) pos_++;
            }
            std::string numStr(s_ + start, pos_ - start);
            out.type = Value::Number;
            out.nval = std::strtod(numStr.c_str(), nullptr);
            return true;
        }
        return false;
    }
};

inline bool parse(const std::string& input, Value& out) {
    if (input.empty()) return false;
    Parser p(input.data(), input.size());
    return p.parse(out);
}

inline std::string escapeString(const std::string& in) {
    std::string out;
    out.reserve(in.size() + 8);
    for (unsigned char c : in) {
        switch (c) {
            case '"': out += "\\\""; break;
            case '\\': out += "\\\\"; break;
            case '\b': out += "\\b"; break;
            case '\f': out += "\\f"; break;
            case '\n': out += "\\n"; break;
            case '\r': out += "\\r"; break;
            case '\t': out += "\\t"; break;
            default:
                if (c < 0x20) {
                    char buf[8];
                    std::snprintf(buf, sizeof(buf), "\\u%04x", static_cast<unsigned int>(c));
                    out += buf;
                } else {
                    out.push_back(static_cast<char>(c));
                }
        }
    }
    return out;
}

inline std::string urlEncode(const std::string& in) {
    static const char* hex = "0123456789ABCDEF";
    std::string out;
    out.reserve(in.size() * 2);
    for (unsigned char c : in) {
        if ((c >= 'A' && c <= 'Z') || (c >= 'a' && c <= 'z') || (c >= '0' && c <= '9') ||
            c == '-' || c == '_' || c == '.' || c == '~') {
            out.push_back(static_cast<char>(c));
        } else {
            out.push_back('%');
            out.push_back(hex[(c >> 4) & 0xF]);
            out.push_back(hex[c & 0xF]);
        }
    }
    return out;
}

} // namespace phjson
